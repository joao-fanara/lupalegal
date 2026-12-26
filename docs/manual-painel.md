<!-- Fonte oficial do manual do LupaLegal.rio (antes Painel de Indícios RJ). O painel mostra este texto em /painel/manual (gerado por
     tools/manual_painel.py). Toda página, fator ou feature nova do painel atualiza este arquivo e sobe a versão (AGENTS.md). -->

# LupaLegal.rio — Manual conceitual

**Versão 1.84**, de 26/12/2026 · Responsável: João Marcel Fanara Corrêa

## Apresentação

### Em palavras simples: o que é este painel

Imagine a mesa de trabalho de um servidor que recebeu uma demanda sobre uma contratação. De um lado, há edições do Diário Oficial; de outro, cadastros de empresas, sanções, contratos, aditivos e portais de transparência. O trabalho não é simplesmente “ter acesso” a tudo isso: é encontrar as peças certas, entender a sequência dos fatos e voltar a cada fonte antes de decidir. O LupaLegal.rio organiza esse percurso. A pergunta que ele ajuda a responder é: **o que os documentos públicos permitem entender e conferir sobre este caso?**

#### Por que isso importa

Uma contratação deixa rastros em vários lugares: o extrato no Diário, o contrato no SIGA, os participantes da licitação, os aditivos, os prazos e os cadastros da empresa. Reunir essas peças manualmente consome tempo e aumenta a chance de perder uma relação importante. O LupaLegal aproxima os registros e mostra sua origem para que o servidor gaste menos tempo procurando e mais tempo compreendendo. Um cruzamento pode revelar, por exemplo, uma empresa com sanção vigente que foi contratada. Isso pode ser sinal de problema, mas também pode ter explicação: a sanção pode não alcançar o Estado ou a origem pode conter erro. O painel organiza a pesquisa; não decide qual explicação é verdadeira.

#### O que o painel não é

- Não acusa ninguém. Aponta **indícios para verificação, nunca culpa**.
- Não substitui os autos, a edição oficial do Diário nem a decisão de quem apura.
- Não é um manual de operação. Este manual explica os conceitos, as fontes e as regras por trás de cada número.
- Os dados vêm de fontes públicas: o Diário Oficial, o SIGA (compras do Estado), o PNCP, a Receita Federal, a CGU e o TSE.

#### As palavras desta apresentação

| Palavra | O que quer dizer |
| --- | --- |
| Indício | Um fato conhecido que torna outro fato mais provável, sem demonstrá-lo |
| Fila | A lista de empresas e contratos, do que merece ser visto primeiro ao que merece menos |
| Fonte | A base pública de onde o painel tira cada dado, como o Diário Oficial ou a Receita Federal |
| Norma | Regra que vem de lei, decreto ou decisão de tribunal |
| Referência técnica | Regra que vem de um guia de auditoria, de um estudo ou de um projeto aberto |
| Escolha do projeto | Decisão tomada aqui, sem norma que a imponha, como os pesos de cada fator |

#### Como o painel funciona, em quatro passos

1. **Demanda.** O servidor parte de uma empresa, um CNPJ, um processo, um contrato ou uma pergunta de acompanhamento.
2. **Reunião.** O painel aproxima Diário Oficial, SIGA, PNCP, Receita, CGU, TSE e outras bases públicas.
3. **Relações.** CNPJ e número de processo ajudam a reconstruir histórico, participantes, vínculos e mudanças. Scores e filtros analíticos continuam disponíveis como recursos auxiliares, não como desfecho.
4. **Verificação.** O servidor abre a fonte, lê o processo no SEI e a edição oficial, registra o que conferiu e decide o próximo passo.

![Do documento à verificação: a demanda inicia o trabalho, o painel reúne fontes e relações, e o servidor confere a origem](/assets/manual/cap00-painel.svg)

#### Como o manual marca cada regra

Cada regra do painel vem com uma etiqueta. **Norma** é lei ou decisão de tribunal. **Referência técnica** é um guia ou estudo. **Escolha do projeto** é decisão tomada aqui. O manual diz quando uma escolha é do projeto, para que ninguém descubra isso sozinho diante de um perito.

#### Exemplo 1: ler uma marcação

*Fictício.* O manual escreve: "Peso 30 (*escolha do projeto*); fundamento: Lei 14.133, art. 156 (*norma*)." Isso quer dizer que a lei define até onde vale a sanção que impede a empresa de contratar. O número 30 foi o projeto que escolheu, para que esse caso apareça cedo na fila. Próximo passo: ao ver um peso no manual, procure a etiqueta ao lado e veja se ele é norma ou escolha.

#### Exemplo 2: a fila não é uma sentença

*Fictício.* A Empresa Alfa aparece no alto da fila e a Empresa Beta aparece lá embaixo. Isso não quer dizer que a Alfa errou e a Beta não. Quer dizer que, com os dados que o painel tem, a Alfa merece ser conferida antes. Próximo passo: abra a ficha da Alfa, veja qual indício a colocou ali e consulte o processo correspondente.

#### Um roteiro em quatro passos

1. Leia o capítulo 1 para entender o que é indício e o que é prova.
2. Leia o capítulo 2 para conhecer as telas e o link de acesso.
3. Leia o capítulo 3 se os termos de compra pública (licitação, dispensa, aditivo) forem novos para você.
4. Vá aos capítulos de cada fonte e de cada fator quando precisar justificar um número.

As seções a seguir explicam em detalhe a origem deste manual e as convenções de leitura, para quem precisa conferir cada afirmação.

Este manual explica **por que** o LupaLegal.rio faz o que faz. O painel é uma infraestrutura de pesquisa, cruzamento e verificação documental da vida pública das contratações do Estado do Rio de Janeiro: reúne o que o Diário Oficial publica com bases de empresas, sanções, compras, benefícios e doações eleitorais, organiza percursos de trabalho e mantém a fonte ao lado de cada afirmação. Score e filas de prioridade são recursos analíticos dentro desse acervo, não a definição inteira do produto.

Não é um manual de operação. Ensina os conceitos, as fontes de dados e as regras por trás de cada número do painel, para que se possa justificar o trabalho diante de peritos, órgãos de controle e gestores.

**Nome.** Desde 07/12/2026 o painel se chama **LupaLegal.rio**, o nome do seu domínio próprio (lupalegal.rio); de 27/11 a 07/12/2026 a tela dizia "Painel de Indícios RJ". O código e o banco são os mesmos do projeto DOERJ fácil (`docs/painel-separacao.md`). O site público do projeto só aparece aqui quando explica o que o painel mostra a mais ou esconde.

**Fontes deste manual.** Tudo foi tirado do repositório do projeto e do que estava no ar em 27/11/2026, com as mudanças implementadas localmente até 03/12/2026: as regras do projeto (`CLAUDE.md`, `AGENTS.md`), os requisitos, o diário de decisões e medições (`STEPS.md`), o registro de falsos positivos, o catálogo de indícios e os pesos escritos no código (`app/Empresas.php`). Quando o repositório não justifica uma escolha, o manual diz isso com todas as letras.

### Convenções de leitura

- **Termo técnico.** Cada termo vem com uma definição simples, a base legal ou técnica e um quadro com exemplo.
- **Quadro de exemplo.** Aparece recuado, com a palavra *Exemplo*. Pessoas, empresas e números dos exemplos são fictícios, salvo quando o texto diz que o caso é real e documentado no projeto.
- **Norma ou escolha.** Cada regra é marcada como *norma* (lei, decreto ou jurisprudência), *referência técnica* (guia de auditoria, estudo ou projeto aberto) ou *escolha do projeto* (decisão tomada aqui, sem norma que a imponha).
- **Nome de campo entre crases**, como `sancao_vigente`, é o nome usado no código. Ajuda o perito a conferir o manual contra o programa.
- **Tabela no celular.** Em tela estreita, cada linha de uma tabela com cabeçalho vira um cartão, com o nome da coluna acima do valor. A tabela original continua no HTML; sem JavaScript, ela continua legível como tabela. Tabelas de chave/valor e as de Créditos, que já têm cartão próprio, não mudam.

> **Exemplo — como ler uma marcação.** "Peso 30 (*escolha do projeto*); fundamento: Lei 14.133, art. 156 (*norma*)." Quer dizer: a lei diz até onde vale a sanção que impede a empresa de contratar; o número 30 foi o projeto que escolheu, para dar prioridade a esse caso na fila de verificação.

# Parte I. Fundamentos

## 1. Como ler este manual

### Em palavras simples: como ler este manual em uma página

Pense em uma pegada na lama. Ela mostra que alguém passou por ali, mas não diz quem foi, nem por quê. Para saber, é preciso seguir o rastro e ouvir quem estava lá. O painel trabalha como quem encontra a pegada. A pergunta que este capítulo responde é: **o que significa dizer que um número do painel é um indício, e não uma prova?**

#### Por que isso importa

Um número alto no painel pode ser sinal de problema. Pode também vir de um nome igual ao de outra pessoa, de um dado digitado errado na origem ou de uma regra legítima que parece estranha vista de longe. O painel não tem acesso aos autos nem ouve as partes. Por isso ele aponta onde olhar primeiro, e a decisão fica com quem confere os documentos.

#### O que isto não é

- Um indício não é uma prova nem uma acusação.
- Um score alto não quer dizer "culpado". Quer dizer "olhe primeiro".
- Os números não substituem a conferência nos autos.
- Os pesos de todos os fatores são escolha do projeto, e o manual diz isso com todas as letras.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Indício | Um fato conhecido que torna outro fato mais provável, sem demonstrá-lo |
| Prova | O que demonstra o fato num processo, com direito de defesa. O painel não produz prova |
| Norma | Regra que vem de lei, decreto, súmula ou acórdão |
| Referência técnica | Regra que vem de guia de órgão de controle, estudo ou projeto aberto |
| Escolha do projeto | Decisão tomada aqui, sem norma que a imponha. Todos os pesos são assim |
| Grau de evidência | Quão forte é a fonte que diz que a conduta é irregular (lei, jurisprudência, auditoria, estudo ou opinião) |
| Validação | Se alguém já mediu quantas vezes o sinal acerta casos reais (forte, média, fraca ou nenhuma) |
| Score | A nota que ordena a fila. Alto é 50 ou mais, médio é 25 ou mais, baixo é menos de 25 |

#### Onde isto aparece no painel

1. **Score e níveis.** Nas telas **Empresas** e **Contratos**, cada linha mostra o nível de risco. O nível ordena a fila e não é um julgamento.
2. **Fatores.** Na ficha de uma empresa ou de um contrato, cada fator vem com a fonte e o fundamento.
3. **Como funciona.** A tela **Como funciona** mostra os pesos e os cortes, lidos do próprio código.

![Indício, verificação e prova: o painel só chega ao primeiro passo](/assets/manual/cap01-indicio-prova.svg)

#### Exemplo 1: o homônimo

*Os nomes abaixo são fictícios, só para ilustrar.* A Empresa Alfa tem um sócio chamado "José da Silva". O órgão que a contratou tem um servidor com o mesmo nome. O painel registra o indício de possível conflito de interesse. Mas "José da Silva" é nome de milhares de pessoas. Só o CPF completo do servidor, que está nos autos, diz se é a mesma pessoa. Por isso o painel escreve "nome igual ao de servidor", e nunca "é o servidor". Próximo passo: peça os autos e compare o CPF completo e as datas.

#### Exemplo 2: o sinal que vale muito pouco sozinho

*Fictício.* A Empresa Beta foi aberta há poucos meses, e esse é o único indício dela. Pelo peso da tabela do manual, esse fator vale 12 pontos, bem abaixo dos 25 do nível médio. Uma empresa nova pode ser um negócio honesto que apenas começou. O Tribunal de Contas da União (TCU) exige que vários indícios apontem na mesma direção antes de se falar em conluio. Próximo passo: veja se há outros fatores na ficha. Se não há, o caso é de baixa prioridade.

#### Exemplo 3: nota igual, força diferente

*Fictício.* Fracionar uma despesa para fugir da licitação é vedado em lei, então o grau de evidência é "lei". Mas ninguém mediu quantas vezes o sinal "várias dispensas que somadas passam do limite" corresponde a fraude de fato, então a validação é "nenhuma". As duas coisas são verdade ao mesmo tempo. Próximo passo: ao citar o indício, diga as duas.

#### Um roteiro em quatro passos

1. Olhe o nível de risco e use-o só para decidir **o que ver primeiro**.
2. Abra a ficha e leia cada fator, com a fonte e a data.
3. Pergunte, para cada fator, qual seria a explicação inocente.
4. Abra o processo no SEI ou a publicação no Diário e confira. Só ali se confirma o indício.

As seções a seguir explicam em detalhe os tipos de regra e os dois graus, para quem precisa conferir os números.

O painel aponta **indícios para verificação, nunca culpa**. Essa frase, escrita nas regras do projeto (`AGENTS.md`), organiza todo o resto: cada número serve para decidir *o que olhar primeiro*, e não para decidir *quem errou*.

### 1.1 Indício, evidência e prova

- **Indício** é um fato conhecido que torna outro fato mais provável, sem demonstrá-lo. No painel, é um cruzamento de dados públicos que merece ser conferido nos autos.
- **Prova** é o que demonstra o fato num processo, com direito de defesa. O painel não produz prova: não tem acesso aos autos, não ouve as partes e trabalha com dados que podem conter erro de digitação na origem.
- **Base:** o Código de Processo Penal (art. 239) define indício como a circunstância conhecida e provada que, relacionada ao fato, autoriza concluir pela existência de outra circunstância. O Tribunal de Contas da União (TCU) exige que indícios **convirjam** para provar conluio (Acórdão 1.798/2024-Plenário, citado no catálogo de indícios); um indício isolado não basta.

> **Exemplo.** A empresa fictícia Alfa Serviços tem um sócio com o mesmo nome de um servidor do órgão que a contratou. Isso é indício de conflito de interesse. Pode ser um homônimo: "José da Silva" é nome de milhares de pessoas. Só os autos, com o CPF completo do servidor, dizem se é a mesma pessoa. Por isso o painel escreve "nome igual ao de servidor", nunca "é o servidor".

### 1.2 Três tipos de regra

| Marca | De onde vem | Exemplo no painel |
| --- | --- | --- |
| Norma | Lei, decreto, súmula ou acórdão com tese | Limite de dispensa por valor (Lei 14.133, art. 75) |
| Referência técnica | Guia de órgão de controle, estudo, projeto aberto | Mínimo de 20 contratos para o fornecedor heterogêneo (Cardinal, da Open Contracting Partnership) |
| Escolha do projeto | Decisão do projeto, sem norma que a imponha | Os pesos de todos os fatores; os cortes de 25 e 50 pontos para risco médio e alto |

O código diz isso de si mesmo: os pesos são "escolhas deste portal, não norma" (comentário de `Empresas::PESOS`). O registro de falsos positivos mantém como **aberto** o item A5: "pesos escolhidos pelo portal, não calibrados com casos já apurados". Um perito deve ouvir isso de quem apresenta o painel, e não descobrir sozinho.

### 1.3 Dois graus que não se confundem

O catálogo de indícios (`docs/indicios/catalogo.yml`) dá a cada tipologia duas notas independentes:

- **Grau de evidência:** quão forte é a fonte que diz que a conduta é irregular (lei, jurisprudência, auditoria, estudo ou opinião).
- **Validação:** se alguém já mediu quantas vezes o sinal acerta casos reais (forte, média, fraca ou nenhuma).

> **Exemplo.** Fracionar despesa para fugir da licitação é vedado em lei (evidência: *lei*). Mas nenhum estudo mediu quantas vezes "várias dispensas que somadas passam do limite" corresponde a fraude de fato (validação: *nenhuma*). O sinal é juridicamente bem fundado e estatisticamente não testado. As duas coisas são verdade ao mesmo tempo.

### 1.4 O que o leitor deve levar

1. Score alto quer dizer "olhe primeiro", não "culpado".
2. Cada fator tem um fundamento, e o manual diz qual e de que grau.
3. Onde a escolha é do projeto, o manual diz que é.
4. Cada erro de regra já encontrado está registrado, com a correção e o teste que impede a volta (Capítulo 16).

## 2. O painel

### Em palavras simples: o painel e suas telas em uma página

Pense em uma central de atendimento com vários guichês. Cada guichê responde a um tipo de pergunta, e uma placa agrupa os guichês parecidos. O painel é assim: cada tela responde a uma pergunta, e o menu junta as telas em quatro grupos. A pergunta que este capítulo responde é: **qual tela devo abrir para a pergunta que eu tenho?**

#### Por que isso importa

O mesmo dado sobre uma empresa aparece em três lugares, com profundidades diferentes: a ficha pública, a área interna e o painel. Quem não sabe disso pode estranhar que uma tela mostre o nome de um sócio e outra mostre só "vínculo detectado". Isso não é erro. A diferença existe por causa do dado pessoal. A tela também não diz se uma empresa errou. Mostra onde começar a procurar.

#### O que o painel não é

- Não é aberto ao público: só entra quem recebe um **link pessoal e temporário**.
- Não chama nenhum serviço de inteligência artificial.
- Não prova nada. O texto do Diário que ele lê vem de um PDF sem valor legal, e a prova continua sendo a edição oficial.
- Não deixa o convidado declarar falso positivo. Isso fica só na área interna, porque muda o score que todos veem.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Link pessoal | O endereço de acesso de cada convidado. Vale 24, 48 ou 72 horas (padrão 48) e pode ser revogado |
| Ficha da empresa | A página de uma empresa, com os fatores, sócios, vínculos, sanções e contratos |
| Para a triagem | O bloco no alto da ficha, só com fatos e fonte, sem pontos nem cor de nível |
| Em dúvida | A marca que o convidado põe num fator, com um parecer. A dúvida não absolve: o fator continua contando |
| Falso positivo | Um fator que o sistema apontou por engano. Só a área interna declara |
| SEI | Sistema Eletrônico de Informações, onde ficam os processos do Estado |
| Triagem | O primeiro olhar que decide o que conferir antes |

#### Por onde começar (18/12/2026)

Imagine que chegou uma manifestação sobre a fictícia Oficina da Serra. Escolha **Partir de uma denúncia ou manifestação** e procure o nome, o CNPJ ou o processo. Se só tiver o número do contrato ou uma palavra do objeto, siga o link para a pesquisa de contratos. A lista de contratos reúne os instrumentos que têm indícios; uma busca vazia nela não descarta a existência do contrato.

As outras tarefas da abertura são **Pesquisar fornecedor e histórico**, **Examinar contratos e aditivos** e **Acompanhar prazos e publicações**. Para comparar pastas ou municípios, use **Órgãos** ou **Mapa** no grupo **Pesquisar**. A seção **Perguntas para conferir** oferece cinco percursos sobre sanção na assinatura, PNCP, prazos, participação dos fornecedores e relações societárias. Cada pergunta abre uma consulta existente; não produz uma conclusão automática.

Na lista de empresas ou contratos, escolha os filtros, abra o nome de um resultado e confira a fonte. Use a seta no alto da ficha para retomar a mesma página com os filtros aplicados. O contorno destaca o item se ele ainda estiver naquela página. A lista pode mudar quando as fontes são atualizadas.

**Mapa sob demanda.** O mapa continua disponível no grupo **Pesquisar** e não ocupa mais a abertura. A camada **Sedes** mostra onde as empresas estão cadastradas; **Execução** mostra onde o serviço foi publicado como realizado. Sede e local de execução não são a mesma coisa. Selecione um município no mapa ou pelo nome e use **Ver empresas**. A falta de registro em uma camada não significa ausência de fornecedor ou de serviço.

**Como a tela foi desenhada para ler (18/12/2026).** Cada etapa da ficha é um bloco com folga em volta; dentro dele, os assuntos se separam por um filete fino e por um espaço de uma linha e meia, e não por caixas dentro de caixas. Entre uma etapa e a próxima há um espaço maior, para o olho entender onde uma acaba e a outra começa. As etiquetas (chips) respiram mais entre si e, na Visão geral, os blocos da página ficam a pelo menos uma linha e meia um do outro. Parágrafos, itens de lista e textos de apoio têm no máximo 72 caracteres por linha, para o olho não se perder na volta da linha; tabelas, listas de dados e filas ocupam a largura toda. Os dados chegam de fora e muitos textos vêm todos em maiúsculas: o objeto do contrato e o nome do órgão aparecem em caixa de frase (com siglas, números romanos e números preservados), e o texto original fica no balão ao passar o mouse. O nome da empresa não muda de letra: só ganha um peso e um espaço que cansam menos o olho. Exportações, roteiros copiáveis e a busca continuam com o texto original. Os rótulos de seção deixam de ser forçados em maiúsculas. Nas filas de empresas e de contratos, os fatores de cada item deixam de ser uma frase corrida: viram uma lista, um por linha, na mesma ordem do score e com o mesmo texto. Os fatores de contexto, que não somam pontos, ficam num grupo à parte sob o rótulo "Contexto, não soma pontos:", dito uma vez só. Nome, CNPJ, órgãos e lista ocupam uma coluna de até 72 caracteres, com a nota e o nível de risco à direita. Cada etapa da ficha tem um filete no topo e um número na sua própria cor, em quatro tons frios que se repetem (azul, verde-água, verde-oliva, cinza-azulado), só para dizer em que etapa a pessoa está. Essas cores não significam risco: vermelho, âmbar e lilás continuam reservados ao nível de risco. No tema claro, o fundo passou a um tom levemente quente. Todos os pares de cor foram medidos contra o mínimo AA (4,5:1 para texto, 3:1 para elementos gráficos). No topo de cada ficha há um índice das etapas, com um link para cada uma (funciona sem JavaScript). Seção sem nenhum registro (sócios, vínculos, contratos e atas, benefícios fiscais) ocupa uma linha só, e a explicação da ausência fica recolhida: ela continua dizendo que a ausência não encerra a verificação. O grafo de relações só é desenhado quando tem mais de dois nós; com menos, a ficha diz isso numa frase. Todas as telas do painel terminam num rodapé simples com o aviso de que o site é independente e não oficial e o link do manual. Em tela larga, a nota da fila fica logo à direita da coluna de texto, e não na borda da tela; no celular a nota continua ao lado, na largura que sobra. Na Visão geral, busca, tarefas, perguntas e panorama factual se sucedem sem cores de risco nem rankings; a cor serve à orientação, nunca a uma conclusão sobre empresa ou contrato. Os itens das filas de empresas e de contratos ganharam mais ar entre si, e o nome, o CNPJ ou os órgãos e a lista de fatores ficam um pouco mais afastados uns dos outros. A mesma regra vale nas telas de Prazos, Contratos publicados com atraso no PNCP, Boletim do SIGA, Sancionados, Tomadas de contas, Inexigibilidade em série e na ficha da empresa (emendas, sanções e publicações): o objeto do contrato e o nome do órgão ou da unidade aparecem em caixa de frase, com o original no balão, e o nome de empresa só ganha peso e espaço, sem trocar as letras. A impressão continua em papel branco, sem vidro e sem esse limite.

**Mesa documental (25/12/2026, proposta local não publicada).** Na Leitura do caso, **Pistas de uma mesma família contam uma única família**; **Anotação** não conta. O ícone **Entenda este sinal** abre o aviso e o método originais sem JavaScript. Os fatos, a raridade com seu denominador e a orientação **Próximo passo** ficam na coluna principal. Quando há achados, a lateral de **Documentos e fontes** lista documentos a pedir e links já existentes, e remete a seções reais da ficha. No celular e impressão, a lateral vem depois dos fatos. Antes dos achados e junto aos fatores, permanece visível a nota curta de que indício não prova irregularidade. Sem denominador, a frequência é não aferível; o percentual convencional não é apresentado como medição. O limite da raridade e a ausência permanecem visíveis; a possível explicação não afirma probabilidade. O resumo copiável preserva a ressalva própria.

#### Onde cada coisa está no painel

1. **Pesquisar.** **Visão geral**, **Empresas**, **Contratos**, **Contratos da ALERJ**, **Licitações da ALERJ**, **Sanções**, **Órgãos** e **Mapa**. Comece pelo caso, pelo fornecedor ou pelo recorte institucional.
2. **Acompanhar.** **Prazos críticos**, **PNCP**, **Boletim SIGA**, **Fluxos** e **Alertas de contratação**. Veja o que vence, foi publicado ou mudou.
3. **Explorar.** **Benefícios fiscais**, **Emendas**, **Tomada de contas**, **Relatórios** e **Dossiês**. Amplie o contexto quando a pergunta pedir.
4. **Entender.** **Como funciona**, **Manual** e **Auditoria**. Confira método, fontes, regras e limites.

![O menu do painel organiza os vinte e um destinos em Pesquisar, Acompanhar, Explorar e Entender](/assets/manual/cap02-menu.svg)

**Prévia visual em teste (26/12/2026).** A passagem do olhar pelo percurso e pelos cartões pode receber uma animação curta. Os números continuam escritos e exatos desde o início. Se o dispositivo pedir movimento reduzido, ou se a página estiver impressa, nada se move. A consulta também funciona sem JavaScript. Na área “Para a triagem”, rótulos laranja em negrito ajudam a separar assunto e valor; o mesmo laranja se aplica a todos os rótulos e não sinaliza risco. Esta mudança está em homologação, não é uma nova medição.

Na **Visão geral**, a pergunta **O que você precisa pesquisar hoje?** abre uma busca por empresa, CNPJ ou número de processo, com rótulo visível e o botão **Pesquisar no acervo** como ação principal. Os quatro atalhos por tarefa explicam o que permitem fazer. O bloco **Da pergunta à fonte** resume o percurso localizar, reconstruir, relacionar e conferir numa região própria, sem cartão dentro de cartão. **Perguntas para conferir** leva a consultas existentes, e **O acervo em números** informa empresas avaliadas com CNPJ, contratos avaliados e empresas com sanção vigente no recorte avaliado, com as datas das fontes. Score, filas ranqueadas, fatores frequentes e mapa não fazem parte dessa abertura; continuam nos destinos próprios. Não há um segundo bloco de links ao final: isso evita repetir caminhos que já estão na busca, nas tarefas, nas perguntas e no menu. Ao abrir uma empresa, a **Ficha da empresa** apresenta identidade, fatos, relações, contratações e caminhos de conferência, além de resumo copiável e versão impressa.

#### Exemplo 1: uma denúncia com número de processo

*Fictício.* Chega uma denúncia que cita o processo de uma compra da Secretaria X. Na **Visão geral**, a pessoa digita o número do processo na busca. O painel leva à empresa. Na ficha, o bloco **Para a triagem** mostra a situação na Receita, as sanções e os órgãos contratantes. Próximo passo: abrir o processo no SEI e comparar com a denúncia.

#### Exemplo 2: a dúvida que não absolve

*Fictício.* Um convidado lê a ficha da Empresa Alfa e marca um fator como **Em dúvida**, com o parecer "pode ser homônimo". Ele espera que o score caia, mas o score não muda. Dúvida é uma anotação, e o fator continua contando. Só um falso positivo declarado na área interna muda a nota. Próximo passo: em vez de esperar a nota cair, confira o dado nos autos.

#### Exemplo 3: um link encaminhado por engano

*Fictício.* Uma auditora da corregedoria recebe um link de 48 horas e o manda, sem querer, a um colega. O colega vê o nome dela no topo de todas as telas. O administrador revoga só aquele link, e os dos outros convidados continuam valendo. O vazamento custa pouco e deixa rastro, porque cada página aberta fica registrada. Próximo passo: avisar o administrador assim que se perceber o engano.

#### Um roteiro em cinco passos

1. Abra o link que você recebeu e confira, no topo, seu nome e a validade.
2. Na **Visão geral**, busque a empresa, o CNPJ ou o número do processo.
3. Abra a **Ficha da empresa** e leia a identidade e, logo depois, o bloco **Para a triagem**.
4. Siga para os fatores, os contratos e as sanções, lendo a fonte e a data de cada um.
5. Abra o processo no SEI ou a publicação no Diário e confira lá.

As seções a seguir explicam em detalhe cada tela, o controle de acesso e o que o convidado pode fazer, para quem precisa conferir as regras.

O LupaLegal.rio organiza documentos e registros públicos para apoiar pesquisa, acompanhamento e verificação. Empresas e contratos podem ser consultados pelo acervo, por tarefas e também por filas analíticas ordenadas por indícios; cada indício mantém fonte, data e fundamento. O sistema entrou no ar em 26/11/2026 e se acessa só por link pessoal e temporário. Desde 18/12/2026, a navegação é organizada pelas tarefas **Pesquisar, Acompanhar, Explorar e Entender**, sem remoção de destinos.

### 2.1 As telas

| Tela | Endereço | Pergunta que responde |
| --- | --- | --- |
| Visão geral | `/painel/` | O que você precisa pesquisar hoje? Abre busca por empresa, CNPJ ou processo, quatro atalhos por tarefa, o percurso Da pergunta à fonte, cinco perguntas para conferir, datas das fontes e panorama factual do acervo. Não abre com score, filas de risco, fatores frequentes ou mapa de sedes; esses recursos continuam nas telas próprias |
| Empresas | `/painel/empresas` | Fila com retorno ao item pela ficha. Quais empresas têm mais indícios (score por empresa, Capítulo 14). Abre com a mesma busca da Visão geral (empresa, CNPJ ou número do processo) e, abaixo, "Filtrar a fila de risco" (nível, órgão e fator), recolhido e aberto só quando um desses filtros está ativo |
| Contratos | `/painel/contratos` | Fila com retorno ao item pela ficha. Quais contratos têm mais indícios (score por contrato, Capítulo 15) |
| Boletim SIGA | `/painel/boletim` | Quais contratos apareceram pela primeira vez na carga do SIGA de hoje e o que merece uma conferência rápida: concentração do valor do dia em um fornecedor, repetição no mesmo dia e preço acima da mediana do Estado, só com regras fixas, sem IA e sem e-mail. Reaparição e recarga ficam fora dos sinais. Um boletim por dia, com histórico (Capítulo 32) |
| Prazos críticos | `/painel/prazos` | O que vence, o que venceu, o que não tem vigência lida e o que está inconsistente na origem, em todas as pastas do Estado ou em uma pasta escolhida (Capítulo 25) |
| Ficha da empresa | `/painel/empresa/{CNPJ ou raiz}` | Por que esta empresa está na fila. Abre pela identidade e segue sete etapas na ordem do HTML: (1) identidade; (2) por que a empresa está na fila, com o bloco "Para a triagem" (situação na Receita, sanções, órgãos contratantes com número de contratos, valor no SIGA, quantidade de fatores e de vínculos), fatores ativos, as três perguntas e as ações de resumo e impressão; (3) o que já foi encontrado nas fontes (Receita, sanções, benefícios fiscais e incentivos, TCE-RJ, capacidade econômica e preço de medicamento); (4) relações (grafo, vínculos, servidores com nome igual e sócio em comum com empresa sancionada); (5) composição societária (sócios, linha do tempo e doações); (6) contratações (Diário, SIGA e inexigibilidades); (7) o que conferir (Leitura do caso, Documentos e fontes, Próximo passo, minutas e o que a ficha não mostra). Só fatos com fonte, sem pontos nem cor de nível. `?orgao=SIGLA` (clicando na sigla do bloco) põe primeiro, com o selo "órgão citado", os contratos daquele órgão no Diário e no SIGA, sem tirar nenhum da lista; `?resumo=1` mostra o resumo de triagem de uma página (quem consultou, as bases e suas datas, o bloco, as sanções e os contratos do órgão citado ou os 10 mais recentes), sem sócios, CPF, nomes de pessoas físicas, grafo, linha do tempo nem doações, com o botão "Copiar resumo" (texto puro para o ofício ou a planilha) e a impressão em uma página. Contratos do Diário, do SIGA e a linha do tempo mostram os 10 primeiros (ou todos os do órgão citado, se forem mais) e recolhem o resto em "Ver os outros N"; a busca da página (Ctrl+F) acha o que está recolhido. "Imprimir esta ficha" leva à versão `?completa=1`, sem nada recolhido. O grafo oferece JSON e GraphML para outros programas (18.5). Uma empresa que só aparece nas bases de benefícios, sem contrato nem sanção no acervo, também tem ficha, marcada com o selo "só nas bases de benefícios" (Capítulo 28) |
| Ficha do contrato | `/painel/contrato` | Por que este contrato está na fila. Cada ficha é de um contrato e de um fornecedor (numa ata com vários, uma ficha por fornecedor; link antigo sem a raiz mostra a escolha). Abre pela identidade e segue seis etapas na ordem do HTML: (1) identidade (empresa, órgão, objeto e processo); (2) por que está na fila, com a pergunta e as datas antes da pontuação quando há sanção na assinatura, os fatores e as três perguntas; (3) o que já foi encontrado nas fontes (publicação, instrumentos, vigência e PNCP); (4) quanto custou e como se compara (valor do SIGA e, quando houver, preço de medicamento); (5) o que mudou ao longo do tempo (histórico de publicações); (6) o que conferir agora (minutas e o que a ficha não mostra; aviso geral no cabeçalho). Os IDs `k-fat`, `k-dados`, `k-preco-med` e `k-his` continuam nas âncoras |
| Órgãos | `/painel/orgaos` e `/painel/orgao/{pasta}` | Quanto cada pasta está exposta a fornecedores com indício (Capítulo 20) |
| PNCP | `/painel/pncp` | Se o órgão publicou o contrato no prazo legal (Capítulo 20) |
| Fluxos de contratação | `/painel/fluxos` | Quais fornecedores ganharam participação na unidade, qual o valor registrado e quais instrumentos explicam a variação? Ver capítulo 26. |
| Mapa | `/painel/mapa` | Onde ficam as sedes e os locais de execução registrados, por município e por camada. Fica no grupo Pesquisar, sob demanda; a Visão geral não repete o mapa. Desde 18/12/2026 o desenho escreve o nome dos oito municípios de maior contagem, a legenda de tamanho traz a unidade ("1 empresa", "2 a 5 empresas") e o item "contorno claro: nenhuma empresa com indício neste município", as etiquetas fora do mapa dizem "Sede em SP: 12 empresas", e a tabela explica "Região imediata: agrupamento de municípios vizinhos do IBGE" |
| Fornecedores sancionados | `/painel/sancionados` | Quais fornecedores do Estado têm sanção federal vigente (CEIS/CNEP), quais delas alcançam o Estado e em quais o contrato foi assinado durante a sanção (Capítulo 24); desde 18/12/2026, também o CADIM da ALERJ, só pessoa jurídica (seção 24.1) |
| Emendas parlamentares da ALERJ | `/painel/emendas` | Quais entidades privadas (associações e fundações) são beneficiárias de emendas impositivas da ALERJ, com o deputado autor, o órgão que executa, o valor e o pago da emenda, e se a mesma entidade tem contrato no SIGA ou sanção registrada. Leitura de contexto, fora do score; sem sessão, não abre (Capítulo 33) |
| Contratos da ALERJ | `/painel/alerj-contratos` | Quais empresas têm contrato em vigor com a Assembleia Legislativa, o que o Executivo contratou das mesmas empresas no SIGA e quais têm sanção ou vínculo com outra empresa. Leitura de contexto, fora do score: a ALERJ é o Poder Legislativo, contratar com ela não é indício, e a página dela não traz data de início nem de fim (Capítulo 34). Sem sessão, não abre |
| Licitações da ALERJ | `/painel/alerj-licitacoes` | Quais editais a ALERJ publica no Sistema de Controle de Licitações: objeto, data da sessão, valor estimado, situação e documentos. Lista de acompanhamento, fora do score e da ficha: a página não traz vencedor nem CNPJ, só mostra as 20 primeiras de cada modalidade, e o nome da modalidade é inferido (Capítulo 35). Sem sessão, não abre |
| Benefícios fiscais e incentivos | `/painel/beneficios` | Quais empresas têm benefício fiscal de ICMS na consulta pública da SEFAZ-RJ ou pedido de incentivo na planilha da CPPDE (CODIN), com norma, tipo, vigência, processo e valores. A busca por CNPJ aceita o número com ou sem pontos, barra e hífen. A caixa **Só empresas com doação a eleito antes do benefício (dado restrito)** reduz as duas abas às empresas em que o cartão do Capítulo 31 (trilha de doação a eleito) aparece, e o recorte aponta onde conferir, não conduta. Sem sessão, não abre (Capítulo 28) |
| Caminhos de verificação | `/painel/caminhos` | Biblioteca de trilhas para conferir benefícios fiscais e incentivos, com listas expansíveis nas fichas, roteiro copiável e retorno estruturado. Abre pelas listas e pela base de benefícios; não está no menu. Sem sessão, não abre (Capítulo 29) |
| Tomada de contas | `/painel/tomada-de-contas` | O que o Diário publicou sobre tomadas de contas (instauração, especial, comissão, revogação, avisos), com classificação automática, trecho da menção e link para a publicação |
| Alertas de contratação | `/painel/inexigibilidade-em-serie` | Listas de contexto, fora do score: quais empresas várias unidades contrataram por inexigibilidade em até 180 dias, somando R$ 5 milhões ou mais, e quais têm R$ 1 milhão ou mais em contratos de uma atividade que só consta entre os CNAEs secundários, além do preço por unidade (Capítulo 29) |
| Evento | `/painel/evento/{id}` | Como foi cada edição de um evento do catálogo: quantas unidades compraram, por qual modalidade, a que preço unitário e de quais fornecedores, com os documentos a pedir (Capítulo 30.7) |
| Dossiês | `/painel/dossies` e `/painel/dossies/{slug}` | Os estudos de caso escritos com IA a partir dos dados do Lupa, ainda não revisados por pessoa, guardados no servidor fora do repositório, com a data dos dados (Capítulo 30.8) |
| Relatórios | `/painel/relatorios` | Os relatórios semanal e mensal do método de leitura de casos, um por período, com o JSON de cada um; a ficha da empresa traz a "Leitura do caso" e a página de Alertas de contratação lista os casos com padrão (Capítulo 30) |
| Consulta à IA | `/painel/consulta-ia` | O pacote de evidência pseudonimizado para pedir apoio a uma ferramenta de IA (Capítulo 16) |
| Como funciona | `/painel/como-funciona` | Os pesos, os cortes de risco e o glossário, lidos do próprio código |
| Manual | `/painel/manual` | Este manual: os conceitos, as fontes e as regras por trás de cada número |
| Auditoria | `/painel/auditoria` | Como o painel decide: fluxogramas tirados do código, catálogo de regras com arquivo e linha e cobertura das telas. Os desenhos e os arquivos para outros sistemas saem em `/painel/auditoria/` (Capítulo 27) |
| Busca | `/painel/busca` | Não é tela: decide se o termo digitado na Visão geral é CNPJ, número de processo ou nome e leva à busca de Empresas. O termo não vai para o log de páginas vistas |
| Tema | `/painel/tema` | Não é tela: o link "Usar tema claro" ou "Usar tema escuro" do cabeçalho grava a escolha num cookie do painel e volta à página em que a pessoa estava. O escuro é o padrão; a impressão sai em branco nos dois |

**Menu.** As telas se agrupam pelas tarefas: **Pesquisar** (Visão geral, Empresas, Contratos, Contratos da ALERJ, Licitações da ALERJ, Sanções, Órgãos, Mapa), **Acompanhar** (Prazos críticos, PNCP, Boletim SIGA, Fluxos, Alertas de contratação), **Explorar** (Benefícios fiscais, Emendas, Tomada de contas, Relatórios, Dossiês) e **Entender** (Como funciona, Manual, Auditoria). Em telas estreitas, o menu vira um botão "Menu" com os mesmos grupos e os mesmos 21 destinos; nenhuma rota foi removida. Na barra larga, os espaços se ajustam e, quando o conjunto não cabe, os itens de cada grupo quebram em linhas, sem esconder destinos nem criar rolagem horizontal.

O manual vive no repositório (`docs/manual-painel.md`) e a tela "Manual" o mostra. Um teste automático falha quando o painel ganha uma tela ou um fator que o manual não cita, e as regras do projeto mandam atualizá-lo junto com qualquer mudança no painel.

A página "Como funciona" lê os pesos e os cortes direto de `Empresas::PESOS`, `PESOS_CONTRATO` e `Empresas::nivelRisco`. Se o código mudar, a tela muda junto, e não há duas versões da regra.

**Identidade e leitura (18/12/2026).** O cabeçalho apresenta a marca do painel e o aviso de pesquisa e verificação documental. A Visão geral começa pela pergunta de trabalho e pela busca, seguida de atalhos, perguntas para conferir, datas das fontes e três contagens factuais do acervo. Não repete score, rankings ou mapa. As telas analíticas continuam acessíveis pelo menu e pelas fichas.

**Prévia pública (18/12/2026).** Na entrada, **Por dentro** reúne os mesmos quatro grupos do painel num índice expansível, feito com `details` e `summary`, sem JavaScript. **Pesquisar** começa aberto; os outros três grupos abrem pelo clique, toque ou teclado. Os 21 destinos continuam no HTML, com os mesmos endereços, e a contagem ao lado de cada grupo informa quantos atalhos ele reúne.

**Panorama factual (18/12/2026).** Os três cartões informam empresas avaliadas com CNPJ, contratos avaliados e empresas com sanção vigente que alcança o Estado no recorte avaliado. As contagens descrevem o que está disponível para pesquisa; não são proporções de irregularidade nem medida de precisão. Alcance e vigência precisam ser conferidos na fonte.

**Fluxos de contratação.** Abra **Acompanhar → Fluxos**. O capítulo 26 explica os filtros, os cálculos e a conferência dos instrumentos.

**Auditoria das regras.** Abra **Entender → Auditoria**. O capítulo 27 explica os fluxogramas, o catálogo e a cobertura.

### 2.2 Quem vê o quê

O mesmo dado sobre empresas aparece em três lugares, com profundidades diferentes. A diferença é o dado pessoal (Capítulo 21).

| Lugar | Quem entra | Nome de sócio e CPF mascarado | Score e indícios |
| --- | --- | --- | --- |
| Ficha pública (`/empresas`) | Qualquer pessoa | Não. Só "vínculo detectado" e "mudança no quadro societário detectada" | Não |
| Área interna (`/interno`) | Equipe, com usuário e senha do servidor | Sim | Sim, e é onde se declara falso positivo |
| Painel (`/painel`) | Convidado com link pessoal | Sim | Sim; o convidado pode marcar "em dúvida" |

**Decisão registrada.** Em 25/11/2026 o usuário decidiu que o painel mostra tudo o que o projeto tem sobre empresas, inclusive nome de sócio, CPF mascarado e coincidência com servidor, e que os links vão só a servidores públicos de confiança, sem código por e-mail (`STEPS.md`, "Painel de monitoramento por link").

### 2.3 O link de acesso

- **Pessoal.** Cada convidado recebe o seu. O nome, a instituição e a validade aparecem no topo de todas as telas e na página impressa.
- **Secreto do lado do servidor.** O código do link é aleatório, de 256 bits. O banco guarda só o *hash* SHA-256 dele: quem copiar o banco não consegue montar o link.
- **Temporário e revogável.** Vale 24, 48 ou 72 horas (padrão 48). A revogação derruba até a sessão já aberta, no pedido seguinte.
- **Registrado.** Cada página aberta fica no registro, com data e IP truncado.
- **Discreto.** A entrada troca o link por um cookie de sessão e tira o código da barra de endereço; as páginas pedem aos buscadores que não as indexem e não mandam o endereço a outros sites (`Referrer-Policy: no-referrer`).

> **Exemplo.** Uma auditora fictícia da corregedoria recebe um link de 48 horas e o encaminha por engano a um colega. O colega verá o nome dela no topo de cada tela. O administrador revoga só aquele link; os dos outros convidados continuam valendo. O vazamento custa pouco e deixa rastro.

**Limite registrado.** O código passa pela URL de entrada e pode ficar no log do servidor web da hospedagem, visível só à conta. Por isso o link expira e é revogável (`STEPS.md`, "Painel por link no ar").

### 2.4 O que o convidado pode fazer

- Ler, filtrar, imprimir a ficha e abrir o processo no SEI e a publicação no Diário.
- Marcar um fator como **em dúvida** e guardar um parecer. Dúvida não absolve: o fator continua contando.
- Preparar uma consulta a uma ferramenta de inteligência artificial com os nomes de pessoas trocados por pseudônimos (Capítulo 16). O painel não chama nenhum serviço de IA.

Declarar **falso positivo** fica só na área interna, porque muda o score que todos veem.

### 2.5 O texto do Diário não tem valor legal

O painel lê o Diário Oficial a partir do PDF que a Imprensa Oficial (IOERJ) serve com o nome `Nao_Possui_Valor_Legal_*.pdf`. O texto serve para achar e cruzar publicações; a prova continua sendo a edição oficial (Capítulo 7).

> **Exemplo.** Um gestor quer anexar o extrato de um contrato a um processo. O painel dá o número do ato, a data e o link da publicação. O documento que vai para o processo é a edição oficial, obtida na Imprensa Oficial.

## 3. A administração pública em oito termos

### Em palavras simples: oito termos da compra pública em uma página

Pense em reformar a cozinha de casa. Primeiro você abre uma pasta com o pedido e os orçamentos. Depois escolhe quem faz o serviço. Assina um contrato com preço e prazo. E, se no meio da obra o prazo aumenta, assina um papel que altera o contrato. A compra do Estado segue o mesmo caminho, só que tudo é público e tem regras em lei. A pergunta que este capítulo responde é: **o que é cada documento e cada procedimento que o painel menciona?**

#### Por que isso importa

O painel lê publicações e cadastros do Estado. Sem saber o que é uma dispensa ou um aditivo, um número parece estranho. Muitas dessas situações são normais e previstas em lei. Outras podem ser sinal de problema. O painel não diz qual é qual. Mostra onde começar a procurar.

#### O que isto não é

- Contratação sem licitação não é irregular em si. A lei permite a dispensa e a inexigibilidade em casos definidos.
- O painel só lê o que o Diário publica sobre os contratos. Quem perdeu uma licitação não aparece.
- Estas definições não substituem a lei. As leis citadas são a Lei 14.133/2021, em vigor, e a Lei 8.666/1993, que ainda rege contratos antigos.

#### Os oito termos

| Palavra | O que quer dizer |
| --- | --- |
| Diário Oficial | O jornal em que o Estado publica seus atos. O painel lê a Parte I, do Poder Executivo |
| Órgão, pasta e vinculada | Órgão é uma unidade da administração. Pasta é uma secretaria de Estado com tudo o que fica sob ela. Vinculada é uma autarquia ou fundação ligada a uma secretaria |
| Processo administrativo e SEI | Processo é o conjunto de documentos de uma compra. O SEI é o sistema eletrônico onde ele fica |
| Licitação e modalidades | Licitação é a disputa pública para escolher o fornecedor. Modalidade é o tipo de disputa, como o pregão e a concorrência |
| Dispensa e inexigibilidade | Compra sem licitação. Na dispensa, a disputa seria possível, mas a lei a dispensa (valor baixo, emergência). Na inexigibilidade, a disputa é impossível |
| Contrato | O acordo assinado, com objeto, valor, prazo e obrigações. Vigência é o período em que vale |
| Ata de registro de preços | Um compromisso de preço: a empresa fornece por aquele preço durante a validade da ata, e o Estado compra quando precisar |
| Aditivo e apostila | Aditivo altera um contrato assinado. Apostila anota mudança que não altera o contrato em si, como um reajuste previsto |

#### Onde isto aparece no painel

1. O **Diário Oficial** é a fonte do extrato de onde o painel tira a empresa contratada.
2. O **processo** aparece como o número que liga o Diário ao SIGA e ao PNCP. Há também o botão **Copiar nº**.
3. A **dispensa** e a **inexigibilidade** aparecem nos fatores de contrato, comparadas com o limite de valor da época.
4. O **aditivo** aparece no histórico de cada contrato, que junta o original e seus aditivos.
5. **Contrato** e **Ata** aparecem juntos, com o rótulo dizendo qual é qual.

![Toda compra nasce num processo, passa pela escolha do fornecedor, vira contrato e pode ter aditivos; o Diário publica o extrato](/assets/manual/cap03-compra.svg)

#### Exemplo 1: a contratação direta que é normal

*Fictício.* Uma enchente destrói a ponte de acesso ao Hospital Z. Esperar uma licitação poria vidas em risco, então o Estado contrata direto, por emergência, a Empresa Alfa para uma passagem provisória. Isso é lícito. O indício aparece só se, um ano depois, a mesma empresa for contratada de novo por emergência para a mesma obra, o que a lei veda. Próximo passo: ver no processo a justificativa da emergência e as datas.

#### Exemplo 2: a ata que parece fracionamento

*Fictício.* O Estado registra o preço de papel A4 por um ano na Ata da Empresa Beta. Em vez de uma compra grande, faz dez pequenas, conforme o estoque baixa. Vistas de longe, parecem uma compra grande dividida para fugir da licitação. Mas são o uso normal da ata, e o catálogo de indícios registra isso como falso positivo conhecido. Próximo passo: confira se as compras são mesmo de uma mesma ata antes de desconfiar.

#### Exemplo 3: o aditivo que chega tarde

*Fictício.* Um contrato de manutenção de elevadores da Secretaria X vence em 31 de março. O aditivo de prorrogação é assinado em 20 de março: normal. Se fosse assinado em 15 de maio, prorrogaria um contrato que já tinha acabado, e isso é indício. Próximo passo: abra o histórico do contrato e compare a data do aditivo com o fim da vigência.

#### Um roteiro em quatro passos

1. Na ficha do contrato, descubra o tipo: licitação, dispensa ou inexigibilidade.
2. Copie o número do processo com o botão **Copiar nº**.
3. Abra a pesquisa pública do SEI, resolva o *captcha* (a verificação anti-robô) e cole o número.
4. Leia no processo a justificativa, os pareceres e as assinaturas. Só nos autos o indício se confirma ou cai.

As seções a seguir explicam cada um dos oito termos em detalhe, com a base legal e os limites de valor, para quem precisa conferir os números.

O painel lê publicações e cadastros do Estado. Para entender o que ele aponta, é preciso saber o que é cada documento e cada procedimento de compra pública. As leis citadas são a Lei 14.133/2021 (a lei de licitações em vigor) e a Lei 8.666/1993 (a anterior, que ainda rege contratos antigos).

### 3.1 Diário Oficial

**O que é.** O jornal em que o Estado publica seus atos: decretos, nomeações, extratos de contratos, avisos de licitação. Publicar é o que torna o ato conhecido e, em muitos casos, válido.

**Base.** Princípio da publicidade (Constituição Federal, art. 37). No Rio de Janeiro, o Diário Oficial do Estado (DOERJ) é editado pela Imprensa Oficial (IOERJ) e sai em partes; o painel lê a Parte I, do Poder Executivo.

> **Exemplo.** Uma secretaria assina um contrato de limpeza. Dias depois, o Diário traz um *extrato*: um resumo com as partes, o objeto, o valor, a vigência e o número do processo. É desse resumo que o painel tira a empresa contratada.

### 3.2 Órgão, pasta e vinculada

**O que é.** *Órgão* é uma unidade da administração. *Pasta* é o nome comum de uma secretaria de Estado, com tudo o que fica sob ela. *Vinculada* é uma entidade com personalidade jurídica própria (autarquia ou fundação) ligada a uma secretaria. *Unidade gestora* é a unidade que compra e paga, como aparece no SIGA.

**No painel.** O Diário publica vinculadas sob o nome da secretaria e às vezes corta o nome do órgão no cabeçalho. O painel junta grafias da mesma pasta e só aceita como pasta o que começa como órgão do Estado; nove nomes cortados ambíguos ficaram separados de propósito (`STEPS.md`, 26/11/2026).

> **Exemplo.** Uma universidade estadual é vinculada à secretaria de ciência e tecnologia, mas tem CNPJ próprio e assina os próprios contratos. No painel, aparece como órgão contratante; quando é ela a contratada por outro órgão, é ente público e fica fora da fila de risco.

### 3.3 Processo administrativo e SEI

**O que é.** Toda compra nasce num *processo*: o conjunto de documentos que registra o pedido, a pesquisa de preços, a escolha do fornecedor e a assinatura. No Estado, o processo é eletrônico, no SEI (Sistema Eletrônico de Informações), com números como `SEI-140001/051381/2025`.

**No painel.** O número do processo é a cola entre fontes: liga o extrato do Diário ao contrato do SIGA e à compra do PNCP. A pesquisa pública do SEI exige *captcha* e não aceita o número pelo endereço; por isso o painel não a automatiza e oferece o link da pesquisa e um botão "Copiar nº".

> **Exemplo.** O analista vê no painel um aditivo suspeito. Copia o número do processo, abre a pesquisa do SEI, resolve o captcha e lê os autos: a justificativa, os pareceres e as assinaturas. É nos autos, e não no painel, que o indício se confirma ou cai.

### 3.4 Licitação e modalidades

**O que é.** *Licitação* é a disputa pública pela qual o Estado escolhe quem vai fornecer, com regras iguais para todos. *Modalidade* é o tipo de disputa.

**Base.** Lei 14.133, art. 28: pregão, concorrência, concurso, leilão e diálogo competitivo. A Lei 8.666 tinha também tomada de preços e convite. O código do painel considera que a 8.666 deixou de valer para contratações novas em 30/12/2023 e, sem o regime informado pelo SIGA, presume 8.666 para o que foi publicado antes de 2024 (`Empresas::regimeContrato`).

| Modalidade | Para quê (resumo) |
| --- | --- |
| Pregão | Bens e serviços comuns; vence o menor preço ou o maior desconto |
| Concorrência | Obras, serviços especiais e de engenharia, entre outros |
| Concurso | Trabalho técnico, científico ou artístico, com prêmio |
| Leilão | Venda de bens do Estado |
| Diálogo competitivo | Solução inovadora desenvolvida com os licitantes |

> **Exemplo.** Uma fundação de saúde precisa de luvas. Publica um pregão eletrônico com prazo para propostas, recebe lances e adjudica à empresa de menor preço. O Diário publica só a vencedora; quem perdeu não aparece (limite discutido no Capítulo 7).

### 3.5 Dispensa e inexigibilidade (contratação direta)

**O que é.** *Contratação direta* é a compra sem licitação, permitida só nos casos da lei. Na *dispensa*, a disputa seria possível, mas a lei a dispensa (valor baixo, emergência). Na *inexigibilidade*, a disputa é impossível (fornecedor exclusivo, artista consagrado, concessionária de água).

**Base.** Lei 14.133, art. 74 (inexigibilidade) e art. 75 (dispensa). Os limites de dispensa por valor que o painel usa estão no código (`Empresas::limiteDispensa`), conferidos nos decretos de atualização em 25/11/2026:

| Regime e período | Compras e serviços | Obras e engenharia |
| --- | --- | --- |
| Lei 8.666, até 18/07/2018 | R$ 8.000,00 | R$ 15.000,00 |
| Lei 8.666, desde 19/07/2018 (Decreto 9.412) | R$ 17.600,00 | R$ 33.000,00 |
| Lei 14.133, até 2022 | R$ 50.000,00 | R$ 100.000,00 |
| Lei 14.133, 2023 (Decreto 11.317) | R$ 57.208,33 | R$ 114.416,65 |
| Lei 14.133, 2024 (Decreto 11.871) | R$ 59.906,02 | R$ 119.812,02 |
| Lei 14.133, 2025 (Decreto 12.343) | R$ 62.725,59 | R$ 125.451,15 |
| Lei 14.133, 2026 (Decreto 12.807) | R$ 65.492,11 | R$ 130.984,20 |

**Emergencial.** Dispensa por emergência ou calamidade (Lei 14.133, art. 75, VIII): contrato de até 1 ano, vedadas a prorrogação e a recontratação da mesma empresa. Na Lei 8.666 (art. 24, IV), 180 dias.

> **Exemplo.** Uma enchente destrói a ponte de acesso a um hospital. Esperar uma licitação poria vidas em risco, então o Estado contrata direto, por emergência, uma construtora para uma passagem provisória. É lícito. O indício surge se, um ano depois, a mesma construtora for contratada de novo por emergência para a mesma obra.

### 3.6 Contrato

**O que é.** O acordo assinado entre o Estado e o fornecedor, com objeto, valor, prazo e obrigações. *Vigência* é o período em que o contrato vale.

**Base.** Lei 14.133, arts. 89 e seguintes. Serviços contínuos podem durar até 5 anos, prorrogáveis até 10 (arts. 106 e 107); na Lei 8.666, até 60 meses (art. 57, II).

### 3.7 Ata de registro de preços

**O que é.** Um compromisso de preço: a empresa vencedora se obriga a fornecer por aquele preço durante a validade da ata, e o Estado compra quando e quanto precisar, sem obrigação de comprar. Cada compra gera um contrato ou uma ordem de fornecimento.

**Base.** Lei 14.133, arts. 82 a 86.

**No painel.** Contratos e atas aparecem juntos ("Contrato" ou "Ata" no rótulo). O catálogo de indícios registra a ata como falso positivo conhecido do fracionamento: compras sucessivas de uma ata são legítimas (tipologia T01).

> **Exemplo.** O Estado registra o preço de papel A4 por um ano. Em vez de uma compra grande, faz dez pequenas, conforme o estoque baixa. Vistas de longe, parecem fracionamento; são uso normal da ata.

### 3.8 Aditivo e apostila

**O que é.** *Aditivo* é o documento que altera um contrato assinado: prorroga o prazo, acrescenta ou suprime quantidade, muda condições. *Apostila* é a anotação de mudanças que não alteram o contrato em si, como o reajuste de preço previsto.

**Base.** Lei 14.133, art. 124 (alterações) e art. 125 (acréscimos até 25% do valor inicial; 50% em reforma).

**No painel.** O histórico de cada contrato junta o original e seus aditivos. Aditivo publicado sem número é juntado ao contrato numerado do mesmo processo e da mesma empresa, quando há um só (falso positivo A3, corrigido em 26/11/2026). Desde 08/12/2026 (`regras-fp-17`), sem contrato único no processo, o aditivo é juntado pelo número do contrato que o próprio título cita ("ao Contrato de Gestão nº 003/2021", ou o objeto, se o título não traz): zeros à esquerda saem e ano de 2 dígitos vira 20AA. Isso vale também quando o processo tem vários contratos, e o contrato original lido sem número recebe o número citado. Só o score por contrato usa isso; a lista pública continua como estava.

> **Exemplo.** Um contrato de manutenção de elevadores vence em 31 de março. O aditivo de prorrogação é assinado em 20 de março: normal. Se fosse assinado em 15 de maio, prorrogaria um contrato que já tinha acabado, o que é indício (fator `aditivo_apos_fim`, Capítulo 15).

## 4. Empresas e pessoas

### Em palavras simples: empresas e pessoas em uma página

Pense no CNPJ como o número da casa de uma família com várias residências: a matriz é a casa principal e cada filial é uma casa de veraneio. A rua e o sobrenome são os mesmos, só muda o número do fim. O painel junta todas as casas numa ficha só. Já as pessoas por trás da empresa ele reconhece pelo nome e por um pedaço do CPF, como se fosse a digital parcial de cada um. A pergunta deste capítulo é: **como o painel sabe que dois registros são a mesma empresa ou a mesma pessoa?**

#### Por que isso importa

Se o painel errasse essa ligação, poderia somar contratos de empresas diferentes ou deixar de somar contratos da mesma empresa. Também poderia tratar dois homônimos como uma pessoa só. Uma ligação errada pode esconder um caso real ou apontar um caso que não existe. Por isso o painel guarda de onde veio cada ligação e só deixa as mais firmes pesarem no score.

#### O que isto não é

- Não é prova de que duas empresas são do mesmo grupo: é a regra de identificação, não de acusação.
- Os dados vêm do Diário Oficial, do SIGA e da base aberta da Receita Federal.
- O painel nunca guarda o CPF completo, só a forma mascarada que a Receita publica.
- Nome igual ao de um servidor público é só coincidência de nome. O painel não tem o CPF do servidor.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| CNPJ | Número de 14 dígitos que a Receita dá a cada estabelecimento de uma empresa |
| Raiz | Os 8 primeiros dígitos do CNPJ, iguais em todos os estabelecimentos da mesma empresa. No painel, a empresa é a raiz |
| Matriz e filial | O final `0001` costuma ser a matriz. Filiais têm outro final, como `0002` |
| Origem do CNPJ | O caminho pelo qual o painel ligou um nome a um CNPJ: Texto, Razão social, SIGA, Confirmada, Manual ou Aproximada |
| Aproximada (selo "confira") | Ligação por nome parecido, ainda sem prova. Não conta no score |
| Quadro societário | A lista de sócios e administradores, com a função de cada um e a data de entrada |
| Qualificação | A função da pessoa na empresa, como sócio-administrador, diretor ou procurador |
| CPF mascarado | Só os 6 dígitos centrais do CPF, como `***123456**`. Junto com o nome, quase não se repete |
| Homônimo | Pessoa diferente com o mesmo nome |

#### Onde isto aparece no painel

1. **A ficha da empresa.** Reúne matriz e filiais numa ficha só. Desde 25/11/2026, 145 raízes que apareciam espalhadas em 332 CNPJs ficaram juntas.
2. **A origem do CNPJ.** Cada ligação entre nome e CNPJ guarda de onde veio. Só a "Aproximada" fica de fora do score.
3. **Os vínculos entre empresas.** O "sócio em comum" aparece quando nome e CPF mascarado coincidem em duas empresas.

![Matriz e filial têm a mesma raiz de CNPJ e aparecem numa ficha só](/assets/manual/cap04-cnpj-raiz.svg)

#### Exemplo 1: matriz e filial na mesma ficha

*Os nomes e números abaixo são fictícios, só para ilustrar.*

A Empresa Beta Logística tem matriz em Niterói (final `0001`) e filial em Campos (final `0002`). Um contrato foi assinado com a filial e uma sanção foi aplicada à matriz. Como a raiz é a mesma, os dois fatos aparecem na mesma ficha. Se o painel olhasse só o CNPJ completo, a sanção ficaria numa ficha e o contrato em outra, e ninguém ligaria uma coisa à outra. Próximo passo: na ficha, confira a data da sanção e a data do contrato.

#### Exemplo 2: o nome sem CNPJ

*Fictício.* O Diário publica "COMERCIAL GAMA LTDA" sem CNPJ. Na base da Receita há uma única empresa com essa razão social, e o painel liga o nome a ela, com origem "Razão social". Se houvesse duas empresas com o mesmo nome, nenhuma seria escolhida: o nome ficaria sem CNPJ, à espera de conferência. Próximo passo: abra a matéria no Diário e procure outro dado que identifique a empresa.

#### Exemplo 3: a armadilha, dois sócios com o mesmo nome

*Fictício.* Duas contratadas têm um sócio chamado João Pereira Lima. Na primeira empresa, o CPF mascarado é `***482913**`. Na segunda, é `***771205**`. O nome é igual, mas os dígitos são diferentes: são dois homônimos, e **não há** "sócio em comum". Se os dígitos fossem iguais, o painel trataria como a mesma pessoa. Nome sozinho não basta, e a empresa ligada por engano não ficou mais suspeita. Próximo passo: confira os dígitos mascarados antes de falar em ligação.

#### Como usar isto na triagem

1. Abra a ficha e veja se o contrato ou a sanção veio de matriz ou de filial.
2. Olhe a origem do CNPJ. Se for "Aproximada" (selo "confira"), trate como pista, não como fato.
3. Ao ver "sócio em comum", confira se o CPF mascarado é igual nas duas empresas.
4. Para nome de servidor, lembre que é só coincidência de nome: o painel diz quantos CPFs mascarados diferentes têm aquele nome.
5. Leve o caso à fonte primária: a matéria no Diário ou o cadastro da Receita.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O painel trabalha com empresas, identificadas pelo CNPJ, e com as pessoas por trás delas, identificadas só pelo nome e por parte do CPF. Este capítulo explica cada identificador e o que ele permite, ou não, afirmar.

### 4.1 CNPJ e raiz

**O que é.** O CNPJ (Cadastro Nacional da Pessoa Jurídica) é o número de 14 dígitos que a Receita Federal dá a cada estabelecimento de uma empresa. Os 8 primeiros dígitos são a **raiz**, comum a todos os estabelecimentos da mesma empresa; os 4 seguintes dizem qual estabelecimento (`0001` costuma ser a matriz); os 2 últimos são dígitos verificadores, calculados a partir dos outros.

**No painel.** A empresa é a raiz. Desde 25/11/2026, matriz e filiais ficam numa ficha só; antes, 145 raízes apareciam espalhadas em 332 CNPJs. O CNPJ lido do Diário só é aceito se os dois dígitos verificadores conferem; erro de leitura fica sem CNPJ, e o nome continua (`STEPS.md`, fases 2 e 3).

> **Exemplo.** A empresa fictícia Beta Logística tem a matriz 12.345.678/0001-90 em Niterói e uma filial 12.345.678/0002-71 em Campos. A raiz das duas é 12.345.678. Um contrato com a filial e uma sanção contra a matriz aparecem na mesma ficha, porque são a mesma empresa.

### 4.2 De onde vem o CNPJ de cada nome

O Diário quase sempre publica só o nome da empresa. Medido em 26/11/2026: o CNPJ escrito no texto aparece em pouco mais de um quarto dos nomes. O painel liga nome e CNPJ por caminhos diferentes e guarda a **origem** de cada ligação:

| Origem | Como se chega ao CNPJ | Conta no score? |
| --- | --- | --- |
| Texto | CNPJ escrito no extrato, depois do nome da empresa, com dígitos verificadores válidos | Sim |
| Razão social | Nome igual à razão social de uma única empresa na base da Receita | Sim |
| SIGA | Mesmo processo no SIGA, com o mesmo fornecedor | Sim |
| Confirmada | CNPJ aproximado com prova independente (mesmo processo no SIGA ou mesma raiz no texto), ou o mesmo nome publicado com CNPJ em outra matéria, ou a mesma raiz na maioria dos processos do nome no SIGA | Sim |
| Manual | Conferência feita por pessoa; nenhuma regra automática a sobrescreve | Sim |
| Aproximada | Mesmas palavras distintivas em outra ordem; aparece com o selo "confira" | **Não** |

**Medição.** Em 26/11/2026, sobravam 3.687 nomes sem CNPJ. A análise desse resto mostrou que é quase todo empresa com nome cortado ou grafia diferente da Receita; só 202 nomes pareciam ser de pessoa física.

> **Exemplo.** O Diário publica "COMERCIAL GAMA LTDA" sem CNPJ. Na base da Receita há uma única empresa com essa razão social: o painel liga o nome a ela, com origem "razão social". Se houvesse duas empresas com o mesmo nome, nenhuma seria escolhida: o nome ficaria sem CNPJ, à espera de conferência.

### 4.3 Quadro societário

**O que é.** A lista de sócios e administradores de uma empresa, com a *qualificação* de cada um (sócio-administrador, diretor, presidente, procurador, sócio sem outra função) e a data de entrada.

**Base.** A Receita Federal publica o quadro na base aberta do CNPJ, mensalmente. Ela traz a data de entrada, mas **não traz a data de saída** nem o histórico de qualificação (conferido nos arquivos em 26/11/2026). A saída só se descobre comparando edições (Capítulo 17).

**Por que a qualificação importa.** A Lei 14.133, art. 160, estende sanções a administradores e a sócios com poder de administração. Por isso o fator `socio_sancionado` só conta quem tem qualificação de administrador, diretor, presidente, titular, empresário ou gerente (falso positivo #17).

**Natureza jurídica.** O código da Receita diz que tipo de entidade é a empresa. O painel usa dois: os que começam por 1 são administração pública (ficam fora da fila) e o 2151 é consórcio de sociedades (não pontua por recém-aberto nem por sucessão, porque nasce para o contrato).

> **Exemplo.** A fictícia Delta Engenharia tem três pessoas no quadro: Ana, sócia-administradora; Bruno, sócio sem função de gestão; Carla, procuradora. Se Bruno estiver no cadastro de sancionados, a empresa não pontua por isso: ele não administra. Se for Ana, pontua.

### 4.4 CPF mascarado

**O que é.** O CPF tem 11 dígitos. A Receita publica o CPF do sócio com máscara, mostrando só os 6 dígitos centrais: `***123456**`. O painel nunca grava CPF completo; guarda só essa forma mascarada, como a Receita a publica.

**Para que serve.** Nome sozinho confunde homônimos. Nome **e** 6 dígitos centrais juntos quase não se repetem: medido nas doações eleitorais, 1 colisão em 35.415 doadores. É a chave usada para dizer que o sócio de duas empresas é a mesma pessoa, ou que um doador é sócio de uma contratada.

**O que não permite.** Cruzar com quem não tem CPF publicado. Servidores aparecem no Diário só pelo nome (e o ID funcional é mascarado na coleta), então "sócio com nome igual ao de servidor" é sempre só coincidência de nome, e o painel diz quantos CPFs mascarados diferentes têm aquele nome.

> **Exemplo.** Duas contratadas têm um sócio chamado "João Pereira Lima" (fictício). Numa, o CPF mascarado é `***482913**`; na outra, `***482913**`. O painel trata como a mesma pessoa e aponta "sócio em comum". Se os dígitos fossem diferentes, seriam dois homônimos e não haveria vínculo.

## 5. Sanções

### Em palavras simples: sanções em uma página

Pense numa carteira de motorista com infrações. Uma multa antiga e paga pesa pouco. Uma suspensão em vigor pesa muito. E uma suspensão dada em outro estado pode não valer onde você vai dirigir. As sanções das empresas funcionam assim: o que importa é o tipo, se ainda vale e quem a aplicou. A pergunta deste capítulo é: **esta empresa já foi punida, e essa punição alcança o Estado do Rio?**

#### Por que isso importa

Sanção é o indício mais forte do painel, porque já foi apurada num processo com direito de defesa. Pode ser sinal de que contratar a empresa merece cuidado. Mas há explicações inocentes: a sanção pode ter acabado, pode valer só para uma prefeitura de outro estado, ou pode estar suspensa por decisão da Justiça (isso o CEIS não mostra). A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é

- Não é uma acusação nova: o painel só repete uma punição que já existe.
- Os dados vêm do SIGA (sanções do próprio Estado) e da CGU (CEIS e CNEP).
- O painel não diz se a sanção impedia aquele contrato específico. Isso se confere nos autos.
- Tem peso no score, mas só a sanção mais grave de cada empresa conta. É como uma multa de trânsito por excesso de velocidade: se o radar pegou o carro duas vezes no mesmo trecho, o painel considera a infração mais grave, não soma as duas. Assim, a mesma história não é contada duas vezes.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Sanção | Punição administrativa a uma empresa que descumpriu contrato ou lesou a administração |
| Impedimento de licitar e contratar | Vale só para o ente que aplicou (União, estado ou município) |
| Declaração de inidoneidade | Vale para toda a administração, em todas as esferas |
| CEIS | Cadastro Nacional de Empresas Inidôneas e Suspensas, da CGU |
| CNEP | Cadastro Nacional de Empresas Punidas, da CGU, com sanções da Lei Anticorrupção |
| Lei 12.846 | A Lei Anticorrupção: responsabiliza a empresa, e não só as pessoas, por atos contra a administração pública |
| PAR | Processo administrativo de responsabilização: onde o órgão apura os atos e aplica as sanções da Lei 12.846 |
| Sanção vigente | Sanção que ainda vale e alcança o Estado (30 pontos) |
| Sanção de outro ente | Sanção vigente que, em regra, não alcança o Estado (15 pontos) |
| Sanção anterior | Sanção já encerrada (10 pontos) |

#### Onde isto aparece no painel

1. **O selo de sanção na lista de empresas.** Marca as empresas com sanção vigente.
2. **A seção de sanções da ficha.** Traz o tipo, a fonte (SIGA, CEIS ou CNEP) e a data final, quando houver.
3. **O score por empresa.** Os quatro fatores de sanção formam um grupo, e só o mais grave conta.

![Quatro tipos de sanção valem 30, 25, 15 e 10 pontos, e só a mais grave de cada empresa conta](/assets/manual/cap05-sancoes.svg)

#### Exemplo 1: a sanção de outro ente

*Os nomes abaixo são fictícios, só para ilustrar.*

A Empresa Epsilon foi impedida de contratar por uma prefeitura do interior de São Paulo. Pela lei, ela continua podendo contratar com o Estado do Rio. Por isso o painel dá 15 pontos (sanção de outro ente), e não 30. Se ela fosse declarada inidônea, valeria 30, porque a inidoneidade alcança todos. Próximo passo: abra a sanção e veja quem a aplicou e de que tipo ela é.

#### Exemplo 2: a armadilha, a multa paga que ainda pontua

*Fictício.* A Empresa Zeta foi multada em 2019, num PAR, por fraudar uma licitação estadual. A multa foi paga e não há mais impedimento. Mesmo assim, o painel dá 25 pontos, o fator da condenação pela Lei 12.846. A empresa já foi condenada por fraude em licitação, e contratos novos com ela merecem uma olhada a mais. Isso não diz que os contratos novos são irregulares. Próximo passo: abra o contrato novo e confira o objeto e a forma de contratação.

#### Exemplo 3: várias sanções, uma só conta

*Fictício.* A Empresa Alfa tem uma sanção encerrada (10 pontos) e uma sanção vigente do Estado (30 pontos). No score por empresa, conta só a mais grave: 30, e não 40. Próximo passo: leia a sanção vigente, com a data final e a fonte.

#### Como usar isto na triagem

1. Abra a ficha e vá à seção de sanções.
2. Leia o tipo e quem aplicou: Estado, União, outro estado ou município.
3. Confira se ainda vale: veja a data final e o status.
4. Lembre que liminar judicial não aparece no CEIS.
5. Para saber se a sanção impedia o contrato, abra o processo e leia os autos.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

Sanção é a punição administrativa aplicada a uma empresa que descumpriu contrato ou lesou a administração. É o indício mais forte do painel, porque já foi apurado em processo com direito de defesa. Mesmo assim, o painel só diz que a sanção existe; se ela impedia aquele contrato é pergunta para os autos.

### 5.1 Os tipos de sanção e o seu alcance

**Base.** Lei 14.133, art. 156: advertência, multa, impedimento de licitar e contratar, e declaração de inidoneidade. O alcance é o que importa para o painel (§§ 4º e 5º):

| Sanção | Quem fica impedido de contratar com a empresa |
| --- | --- |
| Impedimento de licitar e contratar | Só o ente que aplicou (a União, um estado ou um município) |
| Declaração de inidoneidade | Toda a administração, em todas as esferas |

**No painel.** Por essa regra, `alcancaEstado()` separa o que impede contratar com o Estado do Rio (inidoneidade, abrangência em todas as esferas ou sanção aplicada pelo próprio Estado) do que não impede (impedimento de prefeitura ou de outro estado). A primeira medição, sem essa separação, apontou 317 contratadas com "sanção vigente", quase todas de prefeituras; com ela, 68 (falso positivo #7, 25/11/2026).

> **Exemplo.** A fictícia Epsilon Serviços foi impedida de contratar por uma prefeitura do interior de São Paulo. Pela lei, ela continua podendo contratar com o Estado do Rio. No painel, isso conta como "sanção de outro ente" (15 pontos), não como "sanção vigente" (30). Se fosse declarada inidônea pelo TCU, contaria 30: a inidoneidade alcança todos.

### 5.2 CEIS

**O que é.** Cadastro Nacional de Empresas Inidôneas e Suspensas, mantido pela Controladoria-Geral da União (CGU). Reúne sanções que restringem o direito de participar de licitações e de contratar, aplicadas por órgãos de todo o país.

**Base.** Lei 12.846/2013, art. 23.

**No painel.** Baixado todo dia útil (Capítulo 6). A CGU publica o CPF completo de pessoas físicas sancionadas; o painel descarta qualquer campo que o contenha e guarda só o CPF mascarado da Receita (`STEPS.md`, "Sanções federais da CGU").

### 5.3 CNEP

**O que é.** Cadastro Nacional de Empresas Punidas, também da CGU. Reúne as sanções aplicadas com base na Lei 12.846: multas, publicação extraordinária da decisão condenatória e outras.

**Base.** Lei 12.846/2013, art. 22.

**No painel.** Todo registro de pessoa jurídica no CNEP, de qualquer categoria e mesmo antigo, vale o fator `condenada_lei_12846` (25 pontos): a condenação é fato apurado e não expira para o fim de priorizar a verificação (catálogo, tipologia T21).

### 5.4 Lei 12.846 e PAR

**O que é.** A Lei 12.846/2013, conhecida como Lei Anticorrupção, responsabiliza a **empresa** (e não só as pessoas) por atos lesivos à administração pública, como oferecer vantagem a agente público e fraudar licitação ou contrato (art. 5º). O **PAR** (processo administrativo de responsabilização) é o processo em que o órgão apura esses atos e aplica as sanções da lei (art. 6º).

**Por que o painel criou um fator só para isso.** Antes, a condenação em PAR contava como "sanção anterior", 10 pontos, e a empresa multada ficava baixa na fila. No estudo dos casos da Controladoria-Geral do Estado (CGE-RJ), 4 das 13 empresas multadas em PAR estavam fora da fila. O fator foi criado por decisão do usuário em 26/11/2026; o peso de 25 foi proposto pela sessão de trabalho e aprovado pelo usuário em 27/11/2026 (falso positivo #19, que na verdade registra uma subestimação). Na conferência em produção, 38 empresas receberam o fator, e as 11 multadas pela CGE-RJ que estão na fila passaram de risco baixo para médio ou alto.

> **Exemplo.** A fictícia Zeta Comercial foi multada em 2019, num PAR, por fraudar uma licitação estadual. A multa foi paga e não há mais impedimento. Mesmo assim, o painel dá 25 pontos: a empresa já foi condenada por fraude em licitação, e contratos novos com ela merecem uma olhada a mais. Isso não diz que os contratos novos são irregulares.

### 5.5 Sanções do próprio Estado (SIGA)

O Portal de Compras do Estado (SIGA) publica as sanções aplicadas pelos órgãos do Rio de Janeiro: 3.084 registros, 341 vigentes, na verificação de 25/11/2026. Uma sanção do SIGA sem data final só conta como vigente se o status for "Vigente": uma suspensão de 2004 sem data final pontuava num contrato de 2020 (falso positivo #8).

### 5.6a Decisões do TCE-RJ na ficha (contexto, fora do score)

**Em palavras simples.** O Tribunal de Contas do Estado (TCE-RJ) publica seus **votos**: o texto em que o relator explica o que propõe ao colegiado. Um voto pode mandar a administração **suspender pagamentos** a uma empresa (uma **cautelar**, decisão provisória), mandar apurar um **débito** (devolução de dinheiro) ou aplicar **multa**. A ficha da empresa passa a listar os votos que citam o CNPJ dela, com a medida lida do trecho do voto, o órgão, a data, a sessão, o relator (a sigla, sem nome de pessoa) e o link do PDF. É como ver, na ficha, um recorte de jornal sobre a empresa: avisa onde olhar, mas não é a sentença.

**Como ler.** (1) A classificação é **automática**, pelas palavras que falam da própria empresa (do CNPJ de outra parte até o fim da frase): confira no PDF. Integrante de consórcio citado aparece como menção. (2) Cautelar não é condenação, e citação não é culpa. (3) Quando a empresa é **autora** do pedido (por exemplo, uma representação que ela mesma apresentou), o rótulo é "Empresa autora do pedido" e nunca aparece como alvo de medida. (4) **Fora do score**: nenhum fator, nenhum ponto. (5) A ausência de medida do TCE-RJ não atesta regularidade: o Tribunal decide com seus próprios limites, e a decisão pode ser revista. (6) "Ainda não consultado" é diferente de "nenhum voto cita este CNPJ".

**Técnica.** A coleta (`tools/doerj_tcerj.py`, migração 055) busca na Pesquisa Textual do TCE-RJ, base de votos, pela **raiz** do CNPJ formatada, um pedido por empresa, em lotes diários de 600 raízes; a varredura inicial está em andamento e ainda não há medição de cobertura. Só entra voto ou acórdão em que a raiz aparece como CNPJ no próprio trecho; CPF é mascarado. A seção aparece na ficha, no resumo de triagem (só pagamento, débito e multa) e numa linha do bloco "Para a triagem". Empresa ainda não pesquisada aparece como "ainda não pesquisado no TCE-RJ", com quantas já foram pesquisadas, e não como "nenhuma decisão". A fila da coleta põe na frente as empresas com caso de grau padrão e depois pista (`caso_historico`, migração 067), antes da ordem por consulta mais antiga.

**Cobertura da coleta.** A página `/painel/tcerj` (só leitura, só com acesso ao painel) mostra quantas raízes de CNPJ já foram consultadas (nunca, completas, parciais, com erro), os documentos gravados (linhas, GUID, processos, raízes) e quantos por medida. Separa a **última tentativa** (pode ter dado erro) da **última consulta válida** (ok ou parcial) e calcula a idade da consulta válida: mediana, percentil 95 e máxima. Avisa quando uma raiz que tinha documentos passou a ter zero ("Mudança brusca: confira se a fonte mudou de formato"), conta as raízes com erro que têm consulta válida anterior e os documentos descartados na última consulta (sem GUID ou número do processo; sem o CNPJ no recorte). Raízes que não têm 8 dígitos, como o CNPJ alfanumérico, aparecem à parte e não entram na fila. Sem a migração 056, a página mostra só o núcleo e avisa. Nada ali muda score, fila ou classificação.

### 5.6 O grupo das sanções no score

Uma empresa pode ter várias sanções, mas no score por empresa conta só a mais grave do grupo (`Empresas::fatoresQueContam`):

| Fator | Peso | Quando |
| --- | --- | --- |
| `sancao_vigente` | 30 | Sanção vigente que alcança o Estado (SIGA, CEIS, CNEP ou CADIM da ALERJ: inidoneidade e proibição de contratar) |
| `condenada_lei_12846` | 25 | Qualquer registro de pessoa jurídica no CNEP |
| `sancao_outro_ente` | 15 | Sanção vigente de outro ente, que em regra não alcança o Estado |
| `sancao_anterior` | 10 | Sanção já encerrada; no CADIM da ALERJ, também suspensão, advertência e multa, mesmo vigentes |

Os pesos são escolha do projeto; a ordem entre eles segue o alcance legal de cada sanção. **Falso positivo conhecido e não tratado:** uma liminar judicial que suspende a sanção não aparece no CEIS (catálogo, T07).

# Parte II. Fontes de dados

## 6. Como os dados chegam ao painel

### Em palavras simples: como os dados chegam ao painel em uma página

Pense numa biblioteca que recebe livros por dois caminhos. A maioria chega por uma entrega diária, que um funcionário confere na porta antes de guardar. Os livros pesados ou delicados chegam por mensageiro, direto às mãos do bibliotecário. Quem visita a biblioteca só lê o que já está na estante. O painel funciona assim. A pergunta deste capítulo é: **de onde vem cada número da tela, e quão atual ele é?**

#### Por que isso importa

Uma tela que parece "ao vivo" pode estar mostrando dado de semanas atrás. Um número parado pode ser um dado desatualizado, ou a empresa pode mesmo não ter mudado. A tela não diz qual das duas é verdade. Por isso o painel registra as datas das fontes que usou: todo número tem uma data de corte.

#### O que isto não é

- O painel não consulta nenhuma fonte na hora da visita. Ele lê o banco.
- Não é "tempo real": o dia útil começa a ser carregado às 09:15.
- Não é tudo automático: Receita (cadastro) e TSE são recarregados à mão.
- Não mede qualidade da fonte: só confere se o arquivo veio completo.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Fonte | O órgão de onde vem o dado: Diário Oficial, SIGA, CGU, PNCP, Receita Federal, TSE |
| Cron | Agendador do servidor que roda um programa em horário fixo, sem ninguém apertar botão |
| Computador local | Máquina fora do servidor, usada para o que não cabe na hospedagem ou não pode ficar lá |
| ssh e entrada padrão | A conexão segura entre dois computadores e o canal que passa os dados sem criar arquivo |
| Cache | Resultado já calculado, guardado para o painel abrir rápido |
| Conferência de conteúdo | Checagem do arquivo (tipo, tamanho, assinatura), porque "200" só diz que o site respondeu |
| Data de corte | A data da fonte usada no cálculo, como a edição da Receita ou a data de extração do SIGA |

#### Onde isto aparece no painel

1. **A data de corte de cada cálculo.** O score registra a edição da Receita, a data do SIGA e a última edição do Diário.
2. **A fila e as fichas.** Dependem do que o cron gravou e do que o computador local enviou.
3. **Os casos "sem CNPJ".** Dependem da busca feita no computador local, de tempos em tempos.

![Diário, SIGA, CGU e PNCP entram pelo servidor; Receita e TSE pelo computador local; ambos chegam ao mesmo banco e o painel só lê dele](/assets/manual/cap06-caminhos.svg)

#### Exemplo 1: o arquivo errado com cara de certo

*Fictício.* O coletor pede o arquivo de sanções do dia. O site responde "200", mas manda uma página de manutenção em vez do zip. Sem a conferência, o banco seria esvaziado e todas as empresas sancionadas sairiam da fila naquela noite. Com a conferência, o arquivo é recusado e a fila continua com as sanções de ontem. Próximo passo: se um número parecer parado, veja a data de corte da fonte.

#### Exemplo 2: a armadilha, a empresa nova sem CNPJ

*Fictício.* A Empresa Gama aparece no Diário de segunda-feira, mas na quarta ainda está sem CNPJ na ficha. Isso não quer dizer que ela esconda algo. O cron grava as empresas novas, mas a busca do CNPJ pela razão social roda no computador local, de tempos em tempos. Não foi a empresa que ficou suspeita: foi a etapa manual que ainda não rodou. Próximo passo: espere a próxima rodada ou procure o CNPJ na matéria do Diário.

#### Exemplo 3: a semana sem sócios novos

*Fictício.* O computador que roda a tarefa semanal dos sócios ficou desligado no domingo. A tarefa roda quando ele liga de novo, e, se uma edição estiver quebrada na origem, tenta de novo no domingo seguinte. Até lá, as saídas de sócios mostradas são as da última edição comparada. Próximo passo: veja a data de corte antes de dizer que um sócio "ainda" está na empresa.

#### Como usar isto na triagem

1. Antes de interpretar um número, veja de qual fonte ele vem.
2. Confira a data de corte da fonte no cálculo.
3. Lembre-se de que Receita (cadastro) e TSE são carregados à mão.
4. Se algo parecer parado ou faltando, pergunte primeiro se a carga já rodou.
5. Para decidir o caso, volte à fonte primária: o Diário, o SIGA ou o cadastro da CGU.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O painel não consulta nenhuma fonte na hora da visita: lê um banco de dados alimentado por dois caminhos. Quatro fontes (Diário Oficial, SIGA, CGU e PNCP) entram todo dia útil por uma tarefa automática no servidor. A Receita Federal e o TSE passam por um computador local, porque a base da Receita não cabe na hospedagem e porque o histórico de sócios e o CPF dos doadores são dados pessoais que não podem ficar em arquivo no servidor.

![Fontes, onde cada uma é processada e quem lê o resultado](/assets/manual/fontes-de-dados.png)

As setas mostram o caminho do dado. O que vem do computador local chega ao mesmo banco, mas por uma conexão segura, sem passar por arquivo no servidor.

### 6.1 Dois caminhos, e por quê

**Servidor (cron).** Um agendador roda o programa `tools/doerj_cron.py` nos dias úteis às 09:15 de Brasília (requisito RF-COL-34). Ele baixa, confere e grava as quatro fontes que cabem na hospedagem e, no fim, recalcula os resultados que o painel mostra.

**Computador local.** Fica fora do servidor o que não cabe nele ou não pode morar nele:

- **A base da Receita** tem cerca de 7 GB em zip e não cabe na hospedagem. A busca de CNPJ e o cálculo de vínculos rodam contra os zips locais (decisão DP-21, 24/11/2026).
- **A saída de sócios** só se descobre comparando edições antigas da Receita. Guardar os quadros de sócios do passado no servidor seria guardar dado pessoal em arquivo; por isso a comparação roda no computador local (`STEPS.md`, "Agendado em 26/11/2026").
- **O TSE publica o CPF completo do doador.** Ele só existe na memória da ferramenta local, enquanto ela casa doadores com sócios, e nunca é gravado (`docs/doacoes-eleitorais.md`).

**A ponte.** O resultado do computador local vai ao banco pela *entrada padrão* de uma conexão `ssh`. A ferramenta do servidor recusa arquivo e grava tudo numa transação.

> **Termo técnico — cron e entrada padrão.** *Cron* é o agendador de tarefas dos servidores Unix: executa um programa em horário fixo, sem ninguém apertar botão. *Entrada padrão* é o canal pelo qual um programa recebe dados de outro diretamente, sem passar por arquivo. *ssh* é a conexão criptografada entre dois computadores.
>
> **Exemplo.** É a diferença entre ditar um recado por telefone e deixar um bilhete na mesa de alguém. No telefone, nada fica escrito no meio do caminho; o bilhete pode ser lido por quem passar.

### 6.2 Periodicidade de cada fonte

| Fonte | O que se coleta | Quando | Onde roda | Volume carregado (medição) |
| --- | --- | --- | --- | --- |
| Diário Oficial (IOERJ) | PDF da Parte I (Poder Executivo) de cada edição | Dias úteis, 09:15 | Servidor | Acervo desde 03/03/2008, primeira edição disponível na fonte |
| SIGA (Portal de Compras RJ) | `CONTRATOS.zip` e `SANCOES.zip`, sem login | Dias úteis, no mesmo cron | Servidor | 127.660 contratos e 2.505 sanções com CNPJ (25/11/2026), de um total de 131.199 contratos e 3.084 sanções nos arquivos (Capítulo 9) |
| TCE-RJ (votos) | Pesquisa Textual, base de votos, pela raiz do CNPJ de cada contratada; 2 s entre pedidos | Dias úteis, no mesmo cron, 600 raízes por dia | Servidor | Varredura em andamento (sem medição de cobertura) |
| CGU (CEIS e CNEP) | Arquivo do dia; sem ele, tenta até 7 dias atrás | Dias úteis, no mesmo cron | Servidor | CEIS 23.568 e CNEP 1.856 registros (25/11/2026) |
| PNCP, compras | Pregões e concorrências eletrônicas do CNPJ do Estado, dois últimos meses | Dias úteis, no mesmo cron, 4 s entre pedidos | Servidor | 6.254 compras de 01/2023 a 25/11/2026 |
| PNCP, contratos (art. 94) | Termos de contrato do CNPJ do Estado | Dias úteis, no mesmo cron; relê os 2 últimos meses de publicação | Servidor | 16.885 registros, 8.849 termos iniciais assinados desde 2024, em 156 unidades (carga concluída em 27/11/2026) |
| Receita Federal, sócios | Arquivos de sócios de cada edição, só das empresas contratadas | Toda semana, domingo às 3h (tarefa do Windows) | Computador local | 16 edições comparadas; 42.622 eventos, 7.073 saídas (26/11/2026) |
| Receita Federal, cadastro e vínculos | Edição completa (hoje, a de 2026-10) | À mão, a cada nova rodada | Computador local | 15.459 empresas, 4.028 vínculos, 31.917 sócios (26/11/2026) |
| TSE | Doações das eleições gerais de 2014, 2018, 2022 e 2026, só o arquivo do RJ | À mão, por eleição | Computador local | 1.147 linhas em 337 empresas (26/11/2026) |
| Banco de Preços em Saúde (Ministério da Saúde) | Bases anuais compiladas de compras de medicamento (2019 a 2023–2024), cruzadas com os itens dos contratos do SIGA | À mão, a cada base nova (anual) | Servidor | 2.416 compras do Estado casadas em 2019–2024 (10/12/2026, seção 9.4) |
| SEFAZ-RJ (BEFIS) | Consulta pública das empresas que usufruem benefícios fiscais tributários de ICMS, de caráter não geral | Sob demanda; a consulta é uma fotografia | Estação com navegador ou servidor com Playwright; o JSON também pode ser baixado pela tela | 2.280 registros e 1.706 raízes na consulta de 14/12/2026; 1 registro sem CNPJ descartado e 2.265 registros após deduplicação (Capítulo 28) |
| CODIN (CPPDE) | Planilha de resultados das deliberações da CPPDE, por lei ou decreto | Sob demanda; o conjunto de dados declara atualização mensal | Servidor | 1.267 linhas, 1.260 de dados e 7 notas na planilha de 14/12/2026 (Capítulo 28) |

### 6.3 A ordem do cron diário

A ordem importa: cada passo usa o que o anterior gravou (`tools/doerj_cron.py`).

1. **Trava e backup.** Uma execução não concorre com outra, e o banco ganha uma cópia compactada antes da carga (requisito RNF-13).
2. **Diário Oficial.** Baixa as edições, extrai o texto em matérias, mascara CPF, documento de identidade e ID funcional antes de gravar, classifica e carrega.
3. **Contratos e licitações.** Lê dos extratos a empresa contratada e o CNPJ, quando escrito.
4. **SIGA.** Contratos e sanções do Estado; em seguida, confere o CNPJ publicado no Diário contra o titular na Receita e no SIGA.
5. **Confirmação de CNPJ.** Dá CNPJ a nomes que não o tinham, pelas regras do Capítulo 8.
6. **CGU.** CEIS e CNEP, e em seguida os votos do TCE-RJ (lote de 600 raízes, contexto da ficha, fora do score).
7. **PNCP.** Compras (prazo de propostas) e contratos (prazo de publicação).
8. **Outras cargas do portal** (acordos, créditos, pessoal), fora do escopo do painel.
9. **Recálculo dos caches.** Refaz os scores e as telas pesadas para que o painel abra rápido com o dado do dia.
10. **Alertas e leitura de casos.** Cada lista pesada dos Alertas de contratação e a base da leitura de casos (Capítulo 30) são recalculadas num processo próprio, por causa do limite de CPU; depois o histórico diário. O relatório semanal sai na segunda-feira e o mensal no dia 1.

![Fluxo de uma coleta no cron diário, com a conferência de conteúdo](/assets/manual/fluxo-da-coleta.png)

O diagrama vale para cada fonte do cron: se a conferência de conteúdo falha, nada é apagado, e o painel continua mostrando o último dado bom.

### 6.4 "200 não é sucesso"

**Definição.** Na web, o servidor responde a cada pedido com um código. 200 quer dizer "pedido atendido"; 404, "não encontrado"; 429, "pedidos demais, espere". O código diz que o servidor respondeu, não que entregou o arquivo certo.

**Base no projeto.** Regra 2 do `CLAUDE.md`, descoberta no próprio site da Imprensa Oficial: sem chave, ele responde a palavra "Erro." (5 bytes); com chave malformada, responde 200 com corpo vazio. Por isso toda coleta confere o conteúdo: tipo do arquivo, tamanho mínimo, assinatura (`%PDF` no início do PDF, estrutura válida no zip), cabeçalho e número mínimo de linhas.

> **Exemplo.** O coletor pede o arquivo de sanções do dia. O site responde 200, mas manda uma página de manutenção em vez do zip. Sem a conferência, o banco seria esvaziado e todas as empresas sancionadas sairiam da fila naquela noite. Com a conferência, o arquivo é recusado e a fila continua com as sanções de ontem.

### 6.5 O que depende de alguém

Nem tudo se atualiza sozinho. O perito deve saber onde há mão humana:

- **CNPJ de nomes novos.** O cron grava as empresas novas do Diário, mas a busca do CNPJ pela razão social roda no computador local, de tempos em tempos.
- **Cadastro da Receita.** Abertura, situação, natureza jurídica e município vêm da edição completa de 2026-10. A tarefa semanal baixa só os sócios.
- **Tarefa semanal dos sócios.** Depende do computador ligado; se perder o horário, roda ao ligar. Edição quebrada na origem faz a tarefa parar com erro e tentar no domingo seguinte. A edição 2023-08 está quebrada na fonte e foi trocada pela 2023-09.
- **TSE.** Recarregado à mão. A prestação de contas de 2026 ainda muda no TSE e terá de ser recarregada quando fechar.

**Para o perito:** o cálculo do score registra as datas das fontes que usou: a edição da Receita, a data de extração do SIGA e a última edição do Diário (`Empresas::riscos`, campo `fontes`). Todo número do painel tem, portanto, uma data de corte.

## 7. Fonte: Diário Oficial (DOERJ)

### Em palavras simples: o Diário Oficial em uma página

Pense no Diário Oficial como o caderno de recados do Estado. Quando o governo contrata uma empresa, publica um aviso curto nesse caderno. O painel lê esses avisos e anota quem foi contratado, por qual processo e com quais aditivos. A pergunta deste capítulo é: **quem o Estado contratou, e onde isso foi publicado?**

#### Por que isso importa

O Diário é a única fonte que diz, publicada pelo próprio Estado, quem foi contratado, por qual processo e com quais aditivos. Mas ele publica pouco: quase nunca o CNPJ, e só a empresa vencedora. Uma empresa que "não aparece" pode não ter sido contratada, ou pode ter sido publicada com nome cortado ou com CNPJ errado. A tela não diz qual das duas é verdade.

#### O que isto não é

- O texto coletado não tem valor legal. A prova é a edição oficial.
- Não mostra quem perdeu a licitação: o Diário publica só o vencedor.
- Não cobre tudo: as empresas dos contratos e licitações foram extraídas de 2019 a 2026. Antes disso, só pelo SIGA.
- O painel não guarda o PDF, só o texto e o endereço. Se o endereço mudar, o texto continua funcionando.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Edição e caderno | O Diário de cada dia, dividido em cadernos. O painel usa a Parte I (Poder Executivo) |
| Matéria | Cada publicação do Diário (extrato, portaria, aviso), com tipo, número, data e órgão |
| Extrato de contrato | Resumo publicado de um contrato. Traz o campo PARTES, com o órgão e a empresa contratada |
| Máscara | CPF, documento de identidade e ID funcional são trocados por asteriscos antes de gravar |
| Capa | Registro de quem chefiava cada pasta em cada data |
| CNPJ divergente | Linha separada porque o CNPJ publicado era de outra empresa |

#### Onde isto aparece no painel

1. **Os contratos e licitações da ficha.** Vêm dos extratos e das publicações de adjudicação, homologação, dispensa, inexigibilidade e resultado.
2. **A origem "Texto" do CNPJ.** O CNPJ escrito no extrato, aceito só se os dígitos verificadores conferem.
3. **Os links para a edição oficial.** Servem para conferir a matéria no Diário.

![O PDF do Diário é cortado em matérias, o extrato é lido e a empresa aparece na ficha; o texto não tem valor legal](/assets/manual/cap07-diario.svg)

#### Exemplo 1: o extrato lido corretamente

*Os nomes abaixo são fictícios, só para ilustrar.*

O extrato diz: "PARTES: Secretaria de Estado X e a empresa Teta Alimentos Ltda., CNPJ 00.000.000/0001-00". O painel lê "Teta Alimentos Ltda." como contratada e o CNPJ que vem depois do nome. Próximo passo: abra a matéria no Diário e confira o nome e o número.

#### Exemplo 2: a armadilha, o CNPJ do órgão na empresa

*Registrado no projeto (falso positivo #1).* Antes de 24/11/2026, o painel lia o primeiro CNPJ do campo PARTES, que às vezes era o do órgão contratante. Nessa época, 79 empresas chegaram a receber o CNPJ de uma mesma fundação estadual. Se um CNPJ aparece em várias empresas diferentes, o erro pode ser da leitura, não das empresas. Próximo passo: compare o CNPJ da ficha com o da matéria original.

#### Exemplo 3: a empresa que sumiu antes de 2019

*Fictício.* A Empresa Alfa foi contratada em 2016 e não aparece com contrato do Diário na ficha. Isso não quer dizer que ela não tenha sido contratada. As empresas dos contratos foram extraídas só de 2019 em diante. Contratos de antes só entram pelo SIGA, que começa em 2011. Próximo passo: procure o contrato no SIGA.

#### Como usar isto na triagem

1. Na ficha, abra a matéria do contrato ou da licitação.
2. Confira o nome da empresa, o processo e os aditivos no texto.
3. Veja de onde veio o CNPJ: texto, razão social ou outra origem.
4. Lembre que só o vencedor aparece, e que o texto não tem valor legal.
5. Para qualquer decisão, use a edição oficial do Diário.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O Diário é a única fonte que diz **quem o Estado contratou, por qual processo e com quais aditivos**, publicado pelo próprio Estado. Também traz as nomeações e exonerações usadas para achar sócios com nome de servidor.

### 7.1 Como é coletado

O site da Imprensa Oficial não tem API. A coleta repete o que o navegador faz, em três passos verificados contra o site real em 22/09/2026 (`CLAUDE.md`):

1. A página da última edição redireciona para a lista de cadernos do dia.
2. A lista traz um identificador (GUID) para cada caderno; o endereço da lista é a data codificada em base64 três vezes.
3. O PDF sai de um endereço montado com o GUID e uma letra inserida na posição 12, como faz o próprio visualizador do site.

**A chave do PDF é permanente.** A de 15/01/2010 continuava servindo o arquivo em 22/09/2026. Por isso o portal guarda o texto e o endereço, e não o PDF: o acervo cai de 750 MB a 1,5 GB por ano para alguns megabytes, e a impressão digital SHA-256 de cada PDF prova depois de que bytes o texto saiu (Fase 3).

### 7.2 O que se extrai

- **Matérias.** O PDF de cada dia é cortado em matérias, com tipo, número, data e órgão. A perda medida contra o identificador de cada matéria foi de 0,79% (`STEPS.md`, 2008 a 2018).
- **Dado pessoal mascarado antes de gravar.** CPF, documento de identidade e ID funcional viram máscara na extração; o banco nunca vê o número. Em 8 edições de 2010 a 2026, 1.249 documentos foram ocultados em 2.012 matérias (requisito RF-COL-30).
- **Extratos de contrato.** Do campo PARTES sai o nome da empresa contratada, separado do órgão; do texto, o CNPJ, quando houver, aceito só com dígitos verificadores válidos. Em 2026, 99,2% dos instrumentos com PARTES tiveram a contratada lida; numa amostra de 100 conferida à mão, 98 certas.
- **Licitações.** A empresa é lida das publicações que a nomeiam: adjudicação, homologação, dispensa, inexigibilidade e resultado.
- **Capas.** Quem chefiava cada pasta em cada data (`pasta_titular`), usado no indício A das doações.

**Cobertura.** O acervo de texto começa em 03/03/2008, primeira edição disponível na fonte; antes disso o servidor da Imprensa Oficial devolve zero cadernos (DP-18), e há uma lacuna conhecida no caderno principal de 19/03/2008. **As empresas dos contratos e licitações, que alimentam o painel, foram extraídas de 2019 a 2026** (carga de todas as pastas publicada em 24/11/2026: 60.048 linhas de empresa em instrumentos e 12.205 em licitações). Contratos anteriores a 2019 só entram pelo SIGA, que começa em 2011.

### 7.3 Limites

| Limite | Consequência para o painel |
| --- | --- |
| O texto coletado não tem valor legal | Serve para achar e cruzar; a prova é a edição oficial |
| Publica só a empresa vencedora | Sem os perdedores, ficam de fora proposta única, rodízio de vencedores e licitantes ligados no mesmo certame (Capítulo 22) |
| O CNPJ raramente vem escrito | O CNPJ é achado por outras fontes, com a origem marcada (Capítulo 4) |
| Órgãos publicam CNPJ errado | Em 25/11/2026, 290 linhas em 184 CNPJs foram separadas porque o número era de outra empresa (`cnpj_divergente`, falso positivo #3) |
| Datas de fim lidas do texto são imprecisas | O fator de aditivo depois do fim tem tolerância de 30 dias (falso positivo #9) |
| Nome de órgão cortado no cabeçalho | Nove nomes ambíguos ficaram separados de propósito |
| O texto não diz a cidade da capital como município | No mapa, contratos executados na capital caem em "sem local" |
| O PDF mora no servidor da Imprensa Oficial | Se o endereço mudar, os links quebram; o painel continua funcionando com o texto (DP-09) |

> **Exemplo.** O extrato diz: "PARTES: Secretaria de Estado X e a empresa Teta Alimentos Ltda., CNPJ 98.765.432/0001-10" (fictício). O painel lê "Teta Alimentos Ltda." como contratada e o CNPJ que vem depois do nome. Antes de 24/11/2026, lia o primeiro CNPJ do campo, que às vezes era o do órgão contratante: 79 empresas chegaram a receber o CNPJ de uma mesma fundação estadual (falso positivo #1).

## 8. Fonte: Receita Federal (base aberta do CNPJ)

### Em palavras simples: a base da Receita Federal em uma página

Pense na Receita Federal como o cartório que guarda a ficha de cada empresa do país: nome, data de abertura, endereço e quem são os sócios. O painel não consulta o cartório a cada clique. Ele usa uma cópia dessa ficha, tirada uma vez por mês. A pergunta que o leitor tem ao chegar aqui é: **quem é, de verdade, esta empresa, e com quem ela se liga?**

#### Por que isso importa

O Diário quase sempre publica só o nome da empresa. Sem a ficha da Receita, o painel não sabe o CNPJ, não sabe há quanto tempo a empresa existe e não consegue ver que duas contratadas têm o mesmo sócio, o mesmo endereço ou o mesmo telefone. Esses encontros podem ser sinal de empresas combinadas entre si. Também têm explicações inocentes: dois negócios de uma mesma família, o mesmo contador, um prédio comercial com muitas salas. A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é, não prova e não cobre

- **Não é um retrato do dia.** O cadastro vem de uma só edição mensal (2026-10). Abertura, situação e município não têm histórico no painel.
- **Não traz a data de saída de um sócio.** A Receita publica quem entrou e quando, mas não quem saiu. A saída só se deduz comparando duas edições.
- **Pode atrasar.** A data de entrada é a registrada na Receita, que pode chegar meses depois da junta comercial.
- **Não é automática no servidor.** Os arquivos pesam cerca de 7 GB por edição e não cabem na hospedagem. O trabalho roda no computador local do projeto, de tempos em tempos (Capítulo 6).
- **Não tem peso próprio no score.** O que ela alimenta, como a situação cadastral e a idade da empresa, vira fator nos capítulos do score.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Base aberta do CNPJ | O conjunto de arquivos que a Receita publica para qualquer pessoa baixar |
| Edição | Uma cópia mensal dessa base. Há 43 listadas, de 2023-05 a 2026-11 |
| Razão social | O nome oficial da empresa no CNPJ |
| Situação cadastral | Se a empresa está ativa, baixada, suspensa etc., com a data da situação |
| Quadro de sócios | A lista de sócios, com nome, CPF mascarado e data de entrada |
| Vínculo | Ligação entre duas empresas: sócio em comum, uma sócia da outra, mesmo endereço, telefone ou e-mail |
| Aproximada | Marca de um CNPJ achado por palavras parecidas, em outra ordem. Fica fora do score |

#### Onde isto aparece no painel

1. **CNPJ de nomes do Diário.** O nome publicado é comparado à razão social inteira, sem acento, pontuação nem espaço. Só entra se a correspondência for única. Se houver dúvida, o nome fica sem CNPJ e aparece como pendência, em vez de ganhar o número errado.
2. **Ficha da empresa.** Abertura, situação, natureza jurídica, porte e município.
3. **Vínculos e grafo.** Sócio em comum, empresa sócia, endereço, telefone e e-mail (Capítulo 18).
4. **Linha do tempo societária.** Entradas de sócios e saídas deduzidas (Capítulo 17).

#### O caminho do dado

![A Receita publica uma edição por mês, o computador local compara as edições e o painel mostra a saída de um sócio só como um intervalo entre duas edições](/assets/manual/cap08-receita.svg)

A Receita publica uma edição por mês. O computador local baixa e compara. O painel mostra o resultado. Quando o painel diz que um sócio saiu, ele quer dizer: estava numa edição e não está na seguinte. O dia exato não existe. **O que pode atrasar:** a própria publicação da Receita e o ritmo das cargas locais. Uma edição com qualquer arquivo inválido é descartada inteira, para que sócios da parte que falta não pareçam ter saído. Foi o caso da edição 2023-08, quebrada na origem.

#### Exemplo 1: o nome sem sufixo

*Fictício.* O Diário publica "IOTA SERVIÇOS DE LIMPEZA". Na Receita há "IOTA SERVICOS DE LIMPEZA LTDA" e "IOTA SERVICOS DE LIMPEZA ME", com raízes de CNPJ diferentes. Sem o sufixo, as duas são o mesmo nome. O painel não escolhe: deixa o nome sem CNPJ e o lista como pendência. Próximo passo: ler o extrato no Diário e procurar o CNPJ no texto ou no processo.

#### Exemplo 2: a armadilha de leitura, a saída que parece uma data

*Fictício.* A Empresa Alfa tinha o Sócio A na edição de fevereiro e não o tinha na de março. A tela mostra a saída como um intervalo entre as duas edições. Não é possível dizer que ele saiu "no dia 1º de março". Se um contrato foi assinado no meio do intervalo, não dá para afirmar se o Sócio A ainda era sócio. Próximo passo: pedir o contrato social atualizado na junta comercial.

#### Como usar isto na triagem

1. Abra a ficha da empresa e veja abertura, situação e município.
2. Se há vínculo, abra o grafo e veja qual é o elo (sócio, endereço, telefone).
3. Pergunte se o elo tem explicação simples, como família ou contador comum.
4. Para saída de sócio, trate a data como intervalo e confirme na junta comercial.
5. Confirme o CNPJ no Diário ou no processo antes de citar o número.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

A Receita diz **quem é a empresa**: razão social, data de abertura, situação cadastral, natureza jurídica, endereço, telefone, e-mail e quadro de sócios. É dela que saem o CNPJ dos nomes do Diário, os vínculos entre empresas e a linha do tempo societária.

### 8.1 O que a Receita publica

A base aberta sai em edições mensais, num compartilhamento público da Receita (43 edições listadas, de 2023-05 a 2026-11, conferido em 26/11/2026). Cada edição tem três grupos de arquivos:

| Arquivo | O que traz | O que não traz |
| --- | --- | --- |
| Empresas | Razão social, natureza jurídica, porte | Histórico de mudanças |
| Estabelecimentos | Situação cadastral e data da situação, início da atividade, endereço, município, telefone, e-mail | Histórico: só o estado atual |
| Sócios | Nome, CPF mascarado (ou CNPJ, se o sócio é empresa), qualificação, **data de entrada** | **Data de saída** e histórico de qualificação |

Uma edição completa tem cerca de 7 GB em zip: só os sócios somam uns 700 MB, os estabelecimentos uns 5,4 GB. Não cabe na hospedagem, e por isso tudo roda no computador local (Capítulo 6).

### 8.2 Como é usada

1. **CNPJ pela razão social.** O nome do Diário é comparado à razão social inteira, sem acento, pontuação nem espaço. Aceita-se só correspondência única (uma raiz, ou a única com matriz ativa). Uma segunda passada aceita as mesmas palavras distintivas em outra ordem, marcada como "aproximada" e fora do score. Nome sem palavra distintiva não é procurado: "LTDA" lido por engano chegou a casar com uma empresa chamada LTDA (falso positivo #2).
2. **Cadastro.** Abertura, situação, natureza, porte e município de 15.459 empresas, da edição de 2026-10.
3. **Vínculos entre contratadas.** Sócio em comum, uma empresa sócia da outra, mesmo endereço, telefone ou e-mail: 4.028 vínculos em 26/11/2026 (Capítulo 18).
4. **Linha do tempo societária.** Entradas de sócios, e saídas inferidas pela comparação de 16 edições (Capítulo 17).

> **Exemplo.** O Diário publica "IOTA SERVIÇOS DE LIMPEZA" (fictício). Na Receita há "IOTA SERVICOS DE LIMPEZA LTDA" e "IOTA SERVICOS DE LIMPEZA ME". Sem o sufixo, as duas são o mesmo nome: se têm raízes diferentes e nenhuma é a única com matriz ativa, o painel não escolhe. O nome fica sem CNPJ e aparece como pendência, em vez de ganhar o CNPJ errado.

### 8.3 Limites

- **Não há data de saída de sócio.** A saída só se infere: estava numa edição, não está na seguinte. A data vira um intervalo entre duas edições, nunca um dia.
- **A edição 2023-08 está quebrada na origem.** Os arquivos de sócios vêm incompletos (`Socios1.zip` com 262 KB, `Socios8.zip` com 5 MB, e cópias com sufixo `-RF`). Uma edição com qualquer arquivo inválido é descartada inteira, porque uma edição parcial faria todos os sócios da parte que falta parecerem ter saído. Foi usada a 2023-09 no lugar.
- **A data de entrada é a registrada na Receita**, que pode atrasar meses em relação à junta comercial.
- **O cadastro é de uma só edição** (2026-10). Abertura, situação e município não têm histórico no painel.
- **Histórico começa quando a empresa entra na lista.** Contratada nova só tem comparação de sócios a partir da primeira edição baixada depois de aparecer; as 1.502 empresas que entraram na fila só pelo SIGA em 26/11/2026 começam na edição seguinte.
- **Razão social de empresário individual e MEI contém o nome da pessoa.** Esse nome vai como está, inclusive no pacote para IA; empresas não são pseudonimizadas (`docs/falsos-positivos.md`).
- **Homônimos de empresa.** A regra "mesmo nome publicado com CNPJ em outra matéria" pode dar a um homônimo sem CNPJ o número do outro. É risco registrado; a revisão é pela ficha da empresa.

## 9. Fonte: SIGA (Portal de Compras do Estado)

### Em palavras simples: o que é o SIGA

Imagine o caderno de notas fiscais de uma loja: cada compra anotada com data, valor e nome do fornecedor. O SIGA é o caderno de compras do Estado do Rio de Janeiro. Ele lista, todo dia e sem exigir login, os contratos e as sanções aplicadas pelos órgãos estaduais. A pergunta que o leitor tem ao chegar aqui é: **de onde vem o valor, a modalidade e o CNPJ dos contratos que o painel mostra?**

#### Por que isso importa

O Diário quase nunca traz valor, modalidade e CNPJ de forma organizada. O SIGA traz. Com ele, o painel mede quanto cada empresa recebeu, se a compra foi direta ou emergencial, e liga o nome do Diário ao CNPJ certo. Um valor alto pode ser sinal de concentração de compras. Pode ser também um contrato grande e legítimo, de um serviço que só aquele fornecedor presta. A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é, não prova e não cobre

- **Não é o dinheiro pago.** O SIGA lista contratos, não pagamentos.
- **Não mostra quem perdeu.** Não há propostas, só contratos. Não dá para saber quem mais disputou.
- **Não separa obra de compra.** O painel classifica pelo texto do objeto e trata objeto genérico como compra, que tem o limite menor. Isso pode acusar a mais.
- **Não mapeia unidade para pasta.** O SIGA tem 133 unidades, quase todas órgãos inteiros. Para empresas "só no SIGA", fatores que dependem do órgão não disparam.
- **Não guarda pessoa física.** Só fornecedor com CNPJ de 14 dígitos entra.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| SIGA | Sistema de compras do Estado do Rio, o Portal de Compras |
| Unidade | O órgão ou setor que fez a contratação |
| Fornecedor | A empresa contratada |
| Modalidade | O jeito da compra: licitação, dispensa, inexigibilidade etc. |
| Emergencial | Contratação feita sob alegação de urgência |
| Sanção | Punição aplicada a uma empresa. No SIGA, só vale como vigente se o status for "Vigente" |
| Só no SIGA | Selo de uma empresa que aparece no SIGA e não tem contrato lido no Diário |

#### Onde isto aparece no painel

1. **Ficha da empresa.** Os contratos do Portal de Compras aparecem na ficha, e empresas só do SIGA levam o selo **só no SIGA**.
2. **Fila de empresas.** Desde 26/11/2026, empresas só do SIGA também entram na fila.
3. **Fatores do score.** Valor contratado, contratação direta e emergencial, fracionamento, concentração e escalada (Capítulos 14 e 15).
4. **Tela de Fluxos.** Todo o valor vem do SIGA (Capítulo 26).
5. **Preço de medicamento.** Na ficha do contrato e na da empresa, o preço pago por comprimido ou cápsula, ao lado da mediana nacional do ano e do menor preço pago por outro órgão do Estado (seção 9.4). É contexto: não soma pontos.

#### O caminho do dado

![O SIGA publica todo dia, o servidor baixa nos dias úteis, e o mesmo número de processo liga um nome do Diário, sem CNPJ, ao fornecedor do SIGA](/assets/manual/cap09-siga.svg)

O SIGA publica dois arquivos, `CONTRATOS.zip` e `SANCOES.zip`, atualizados todo dia. O servidor do painel baixa nos dias úteis, às 09:15 de Brasília, no mesmo agendador das outras fontes (Capítulo 6). **O que pode atrasar:** fim de semana e feriado, quando o agendador não roda, e qualquer revisão de valor feita no SIGA, que altera a série histórica depois. Em 25/11/2026, o painel tinha lido 131.199 contratos desde 2011, 98% com CPF ou CNPJ do fornecedor.

#### Exemplo 1: o processo que liga dois nomes

*Fictício.* O Diário publica um contrato com "Empresa Alfa", sem CNPJ, no processo SEI-000000/000123/2025. No SIGA, o mesmo processo tem o fornecedor "Empresa Alfa Ltda", com CNPJ. O painel liga os dois pelo processo e passa a conhecer o valor, a modalidade e as sanções da empresa. Próximo passo: abrir a ficha e conferir se o CNPJ bate com o nome do Diário.

#### Exemplo 2: a armadilha de leitura, o valor que não é pagamento

*Fictício.* O SIGA mostra um contrato de R$ 5 milhões com a Empresa Beta. Isso é o valor do contrato registrado. Não quer dizer que a Beta recebeu R$ 5 milhões: o contrato pode ter sido pago em parte, ter sido rescindido ou ter mudado de valor por aditivo. Próximo passo: consultar os registros de execução financeira antes de falar em dinheiro recebido.

#### Como usar isto na triagem

1. Na ficha, veja os contratos do Portal de Compras e a modalidade de cada um.
2. Se a empresa tem o selo **só no SIGA**, lembre que o Diário não foi lido para ela.
3. Anote o número do processo.
4. Abra o processo no SEI e leia a justificativa da compra.
5. Para sanção, confira o status: só "Vigente" conta como vigente.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O SIGA é o sistema de compras do Estado do Rio de Janeiro. Ele publica, todo dia e sem login, a lista de contratos e a de sanções aplicadas pelos órgãos estaduais. Para o painel, é a fonte de **valores, modalidade de compra e CNPJ do fornecedor**, coisas que o Diário quase nunca traz em forma estruturada.

### 9.1 O que é coletado

| Arquivo | Conteúdo (verificado em 25/11/2026) |
| --- | --- |
| `CONTRATOS.zip` | 131.199 contratos desde 2011, 98% com CPF ou CNPJ do fornecedor; processo, unidade, objeto, vigência, valores, tipo de aquisição, marca de emergencial, regime legal e a data de publicação no Diário |
| `SANCOES.zip` | 3.084 sanções, 341 vigentes; 2.505 delas com CNPJ, as únicas que se ligam a uma empresa (Capítulo 6) |

Os dois são texto separado por ponto e vírgula, sem login, atualizados diariamente. Os dados abertos do Estado apontam para o mesmo arquivo. O painel grava só fornecedor com CNPJ de 14 dígitos; CPF de fornecedor pessoa física não entra.

### 9.2 Para que serve

- **Dar CNPJ a nomes do Diário.** O mesmo processo no Diário e no SIGA liga o nome ao CNPJ do fornecedor. Nos dados de 2026, 75% dos processos com empresa estavam no SIGA, e a ligação resolveu 75,8% dos nomes sem CNPJ (2.036 de 2.685).
- **Conferir o CNPJ publicado.** Se o nome do Diário não bate com o titular do CNPJ no SIGA e na Receita, o número não junta a empresa (`cnpj_divergente`).
- **Medir.** Valor contratado, contratação direta e emergencial, fracionamento, concentração, escalada, fornecedor heterogêneo, valor pago acima do contratado e regime legal do contrato (Capítulos 14 e 15).
- **Ampliar a fila.** Desde 26/11/2026, empresas que aparecem só no SIGA, sem contrato lido no Diário, também entram na fila, com a etiqueta "só no SIGA". Eram 11.305 raízes e R$ 38,7 bilhões fora da avaliação, entre elas 162 contratadas com registro no CEIS ou CNEP (falso positivo aberto A8, resolvido).

> **Exemplo.** O Diário publica um contrato com "KAPA DISTRIBUIDORA" (fictício), sem CNPJ, no processo SEI-000000/000123/2025. No SIGA, o mesmo processo tem o fornecedor KAPA DISTRIBUIDORA DE MEDICAMENTOS LTDA, com CNPJ. O painel liga os dois pelo processo e passa a conhecer o valor, a modalidade e as sanções da empresa.

### 9.3 Limites

- **Sem perdedores.** O SIGA lista contratos, não propostas: não dá para saber quem mais disputou.
- **Não separa obra de compra.** O limite de dispensa é diferente para cada uma; o painel classifica pelo texto do objeto e trata objeto genérico como compra, o limite menor (pode acusar a mais; correção A2 de 26/11/2026).
- **Unidade não é pasta.** O SIGA tem 133 unidades, quase todas órgãos inteiros que atuam no Estado todo. Não há mapa de unidade do SIGA para pasta do Diário; por isso, para empresas "só no SIGA", os fatores que dependem do órgão (sócio em comum no órgão, servidor do mesmo órgão, sucessão) não disparam.
- **Sanção sem data final.** Só conta como vigente se o status for "Vigente" (falso positivo #8).
- **Listas próprias dos órgãos não foram usadas.** Na tentativa de 25/11/2026, uma deu erro 404, outra carregava por JavaScript e outra falhou no certificado.

### 9.4 Preço de medicamento (contexto, 09/12/2026)

**Em palavras simples.** É como conferir a nota do mercado com o folheto de ofertas: se a farmácia do hospital pagou R$ 0,60 por um comprimido que outras prefeituras compraram a R$ 0,22 no mesmo ano, a ficha mostra os dois números lado a lado. Não diz que houve sobrepreço; diz onde vale perguntar. Exemplo fictício: um órgão pagou R$ 0,95 a cápsula; a mediana do país no ano foi R$ 0,35; outro órgão do Estado pagou R$ 0,38. A ficha mostra "2,7 vezes a mediana" e "2,5 vezes o menor do Estado".

- **Fontes.** Itens dos contratos do SIGA (`CONTRATOS.zip`, arquivo de itens, com quantidade e preço unitário) e o Banco de Preços em Saúde do Ministério da Saúde (bases anuais compiladas, compras públicas de todo o país com preço unitário; de 2019 a 2023–2024; as de 2019 a 2021 usam outros nomes de coluna, traduzidos na leitura desde 10/12/2026). Coletor `tools/doerj_preco_medicamento.py`.
- **O que entra.** Só comprimido e cápsula sem qualificador (orodispersível, revestido e de liberação prolongada ficam de fora), porque aí a unidade é inequívoca. O casamento é por princípio ativo (em qualquer ordem: "cloridrato de fluoxetina" = "fluoxetina cloridrato"), dose e forma, no mesmo ano. Linhas repetidas do BPS contam uma vez.
- **As duas referências.** A **mediana nacional** do ano, só com 5 ou mais compras no BPS (com o 1º e o 3º quartis), e o **menor preço pago por outra contratação do Estado** no mesmo ano, com o órgão.
- **Onde aparece.** Na ficha do contrato, todos os itens de medicamento casados daquele contrato. Na ficha da empresa, só as compras que ficaram 1,5 vez ou mais acima de uma das referências, as 20 de maior excesso estimado, com o resumo de quantas foram comparadas.
- **Medição (10/12/2026, documento 18).** Em 2019–2024, 2.416 compras casadas, R$ 20,7 milhões; ao preço mediano do BPS custariam R$ 19,1 milhões, e o Estado pagou 8,5% acima. 189 compras a 2 vezes a mediana ou mais, R$ 665 mil de excesso estimado. Só com 2022–2024 (09/12/2026) eram 1.517 compras e 12,7% acima. O caso mais forte compara com o próprio Estado: a Secretaria de Saúde comprou espironolactona e pregabalina a menos da metade do que outro órgão pagou no mesmo ano.
- **Limites.** O SIGA não informa a marca, e o BPS mistura genérico e marca; importação por falta do produto e compra pequena custam mais com razão legítima; o BPS só tem o que estados e municípios registraram; o ano é o da contratação, não o da entrega. Por isso é contexto e **fica fora do score**.

## 10. Fonte: PNCP

### Em palavras simples: o que é o PNCP

Pense em um quadro de avisos público na porta da prefeitura, onde cada edital fica afixado com a data do aviso e a data limite para entregar propostas. O PNCP, o Portal Nacional de Contratações Públicas, é esse quadro, só que federal e na internet. Todos os entes públicos publicam ali editais, compras e contratos feitos pela Lei 14.133. A pergunta que o leitor tem ao chegar aqui é: **de onde vem o prazo que a empresa teve para mandar a proposta?**

#### Por que isso importa

Prazo curto demais pode atrapalhar a concorrência: quem não estava preparado não consegue participar, e o fornecedor já escolhido leva vantagem. Também pode ser normal, como uma compra pequena e simples, um erro de preenchimento ou um edital republicado. A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é, não prova e não cobre

- **Não mostra quem perdeu.** Só o vencedor de cada item, sem os participantes nem o número de propostas.
- **Não cobre a Lei 8.666.** Só a era da Lei 14.133.
- **Não cobre todo o Estado.** Só o CNPJ do Estado. Autarquias e fundações com CNPJ próprio podem ter publicado fora dele.
- **Não é regra rígida.** O painel marca menos de 8 dias úteis, o mínimo para bens. Desde 08/12/2026 marca menos de 10 quando o PNCP declara **todos** os itens da compra como serviço (serviço comum, art. 55, II, a). Serviço especial e obra, com mínimos maiores, e compra ainda sem os itens lidos passam sem marcação. É um erro a favor da empresa.
- **Conta só feriado nacional.** Sem os estaduais, o painel conta dias úteis a mais.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| PNCP | Portal Nacional de Contratações Públicas |
| Edital | O aviso que abre a compra e diz as regras |
| Prazo de propostas | Dias úteis entre a divulgação do edital e a entrega das propostas |
| Dia útil | Dia sem fim de semana nem feriado nacional |
| `prazo_curto` | Fator que marca um contrato cujo prazo ficou abaixo do mínimo de 8 dias úteis (10 para serviço comum) |
| Contratação direta | Compra feita sem licitação |
| Termo de contrato | O documento do contrato, que a lei manda divulgar no PNCP |

#### Onde isto aparece no painel

1. **Fator `prazo_curto`** na ficha do contrato (Capítulo 15), com o número do PNCP para conferir.
2. **Tela PNCP.** Mostra se o órgão publicou o contrato no prazo legal (Capítulo 20).
3. **Indicador "% prazo curto"** por órgão (Capítulo 20).

#### O caminho do dado

![Num pregão fictício, as propostas fecham 7 dias úteis depois da divulgação, abaixo do mínimo de 8 dias para compra de bens](/assets/manual/cap10-pncp.svg)

O Estado publica no PNCP com o próprio CNPJ, informando a unidade e o processo SEI. O coletor busca mês a mês os pregões e as concorrências eletrônicas, com 4 segundos entre um pedido e outro, porque o PNCP responde "pedidos demais" depois de uns 10 pedidos seguidos. O agendador diário revisa os dois últimos meses (Capítulo 6). Um segundo coletor traz os termos de contrato, sem fornecedor pessoa física. **O que pode atrasar:** o limite de pedidos do PNCP, edital republicado com prazo reaberto e data mal preenchida na origem, que geram prazo curto só na aparência.

#### Exemplo 1: o prazo que não dispara

*Fictício.* Um pregão de medicamentos é divulgado numa segunda-feira, e as propostas fecham na quarta-feira da semana seguinte: 7 dias úteis. O mínimo para bens é 8. O contrato recebe `prazo_curto`. Se as propostas tivessem fechado na quinta, com 8 dias úteis, não haveria marcação. Próximo passo: abrir o edital pelo número do PNCP e conferir as duas datas.

#### Exemplo 2: a armadilha de leitura, o prazo curto que não é

*Fictício.* A Secretaria X publica um edital em 1º de março com propostas até 5 de março. Parece prazo curto. Mas era uma republicação: o edital original foi divulgado em 15 de fevereiro e só ganhou nova data. O painel pode marcar prazo curto sem que a concorrência tenha sido prejudicada. Próximo passo: ler o histórico do edital no PNCP antes de concluir qualquer coisa.

#### Como usar isto na triagem

1. Na ficha do contrato, veja se há o fator `prazo_curto`.
2. Abra o número do PNCP no portal.
3. Confira a data de divulgação e a data de entrega das propostas.
4. Veja se houve republicação ou prorrogação.
5. Se o prazo ficou mesmo abaixo da lei, anote o processo e leia a justificativa no SEI.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O Portal Nacional de Contratações Públicas (PNCP) é o site federal em que todos os entes publicam editais, compras e contratos feitos pela Lei 14.133 (art. 174). Para o painel, traz duas coisas que nenhuma outra fonte dá: **as datas do prazo de propostas** de cada compra e **a data em que o contrato foi publicado**.

### 10.1 Como é coletado

Pela API pública do PNCP, sem login. O Estado do Rio publica com o CNPJ 42.498.600/0001-71, informando a unidade e o processo SEI. O coletor (`tools/doerj_pncp.py`) busca mês a mês os pregões e as concorrências eletrônicas desse CNPJ, com 4 segundos entre pedidos: o PNCP responde 429 ("pedidos demais") depois de uns 10 pedidos seguidos. A carga inicial, de 26/11/2026, trouxe 6.254 compras de 01/2023 a 25/11/2026, sem falhas; o cron diário revê os dois últimos meses.

Um segundo coletor, dos **contratos** publicados no PNCP, está no ar desde 27/11/2026 (`tools/doerj_pncp_contratos.py`, migração 052). Ele não grava fornecedor pessoa física: nem CPF nem nome.

### 10.2 Para que serve

- **Prazo de propostas** (fator `prazo_curto`, Capítulo 15). A Lei 14.133, art. 55, fixa o mínimo de dias úteis entre a divulgação do edital e a entrega das propostas: 8 para bens por menor preço, 10 para serviços comuns, mais para obras e serviços especiais.
- **Prazo de publicação do contrato** (indicador do órgão, Capítulo 20). A Lei 14.133, art. 94, condiciona a eficácia do contrato à sua divulgação no PNCP em até 10 dias úteis (contratação direta) ou 20 (licitação) da assinatura.

> **Exemplo.** Um pregão fictício de medicamentos é divulgado numa segunda-feira, e as propostas fecham na quarta-feira da semana seguinte: 7 dias úteis. Para compra de bens, o mínimo é 8. O contrato que sair desse pregão recebe o fator `prazo_curto`. Na conferência de 26/11/2026, um padrão real assim se repetia em vários pregões de medicamentos de uma mesma universidade estadual.

### 10.3 Limites

- **Só a vencedora.** Os resultados trazem só o vencedor de cada item, com valor unitário e desconto. Nem os participantes nem o número de propostas (conferido no Manual de Integração do PNCP, item 11.17).
- **Só a era da Lei 14.133.** Contratos da 8.666 não estão lá.
- **Só o CNPJ do Estado.** Autarquias e fundações com CNPJ próprio podem publicar fora dele e ficar de fora; está registrado como ponto a conferir.
- **Casamento com o contrato.** A compra do PNCP é ligada ao contrato do Diário pelo processo e, além disso, pela área do objeto ou por valor compatível (entre 0,5 e 2 vezes). Antes dessa exigência, o casamento só pelo processo marcava 147 contratos; com ela, 108 (falso positivo A6).
- **Regra conservadora.** O painel marca menos de 8 dias úteis e, quando o PNCP declara todos os itens como serviço, menos de 10 (A7, corrigido em 08/12/2026, `regras-fp-18`; o coletor lê a natureza dos itens só das compras de 8 ou 9 dias úteis, 200 por execução, então o acúmulo leva algumas execuções). Compra mista (bem e serviço) usa o mínimo de bens. Serviço especial e obra (25 dias úteis), técnica e preço e contratação integrada passam sem marcação: é falso negativo, não falso positivo. O órgão pode declarar o item errado no PNCP: o detalhe do fator diz "itens declarados como serviço" e a conferência é o edital.
- **Feriados.** Contam-se só os feriados nacionais. Sem os estaduais, o painel conta dias úteis a mais, o que também erra a favor da empresa.
- **Republicação e dado errado.** Edital republicado com prazo reaberto e data mal preenchida na origem podem gerar prazo curto aparente; o cartão traz o número do PNCP para conferir.

## 11. Fonte: CGU (CEIS e CNEP)

### Em palavras simples: a lista de sanções da CGU em uma página

Pense na lista de maus pagadores que as lojas consultam antes de vender a prazo. A Controladoria-Geral da União (CGU) mantém duas listas assim para empresas punidas: o CEIS, de empresas inidôneas e suspensas, e o CNEP, de empresas punidas pela Lei Anticorrupção. O painel consulta uma cópia dessas listas todo dia. A pergunta que o leitor tem ao chegar aqui é: **esta empresa já foi punida em algum lugar do país?**

#### Por que isso importa

O SIGA só lista sanções do Estado do Rio. Uma empresa punida por um órgão federal, por outro estado ou por um município só aparece nas listas da CGU. Uma sanção pode ser sinal de que a empresa merece mais cuidado antes de uma nova contratação. Pode ser também uma punição antiga, já cumprida, de outro ente e sem relação com o contrato atual. A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é, não prova e não cobre

- **Não mostra liminar.** Uma decisão judicial que suspende a sanção não aparece no CEIS. O painel pode mostrar como vigente uma sanção suspensa na Justiça.
- **Depende do que o órgão informou.** Se a abrangência foi registrada errada na origem, a classificação herda o erro.
- **Não guarda o CPF completo.** O painel só grava o CPF mascarado da Receita.
- **Pode estar um pouco atrasada.** Numa semana sem publicação da CGU, o painel fica com o último arquivo bom, de até 7 dias antes, ou com o anterior a ele.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| CGU | Controladoria-Geral da União |
| CEIS | Cadastro de Empresas Inidôneas e Suspensas |
| CNEP | Cadastro Nacional de Empresas Punidas |
| Sanção | A punição aplicada, como proibição de contratar |
| Alcança o Estado | A sanção vale também para contratar com o Estado do Rio |
| De outro ente | A sanção foi aplicada por outro órgão e talvez não valha aqui |
| Raiz do CNPJ | Os 8 primeiros dígitos, que identificam a empresa e todas as suas filiais |
| CPF mascarado | O CPF com parte dos dígitos escondida |

#### Onde isto aparece no painel

1. **Ficha da empresa.** As sanções ligadas à empresa, com a informação de quem as aplicou e se alcançam o Estado.
2. **Fatores do score.** Os fatores de sanção, de sócio sancionado e de sucessão (Capítulo 5 e Apêndice A).
3. **Empresas só no SIGA.** Entre elas, 162 contratadas tinham registro no CEIS ou no CNEP.

#### O caminho do dado

![O coletor tenta o arquivo de hoje, volta até 7 dias se ele ainda não saiu e só grava depois de conferir zip, cabeçalho e número de linhas](/assets/manual/cap11-cgu.svg)

O Portal da Transparência publica um arquivo por dia para cada cadastro. O coletor roda no agendador diário, logo depois do SIGA (Capítulo 6). Se o arquivo do dia ainda não saiu, o portal responde com erro 403, e o coletor volta um dia, até 7. O arquivo só é aceito se for um zip válido, com o cabeçalho esperado e um número mínimo de linhas. Se falhar, ficam os dados anteriores. **O que pode atrasar:** a publicação da CGU, o fim de semana e o feriado.

#### Exemplo 1: sanção federal que alcança o Estado

*Fictício.* A Empresa Alfa aparece no CEIS com uma proibição de contratar aplicada por um órgão federal, com abrangência nacional. O painel liga a sanção à empresa pela raiz do CNPJ e a classifica como "alcança o Estado". Próximo passo: abrir a sanção, ler o órgão, a data e o prazo e confirmar se ela ainda vale.

#### Exemplo 2: a armadilha de leitura, o CPF no meio do processo

*Fictício.* Uma sanção traz no campo "processo" o texto "PA 123/2024 – interessado 12345678901". O número de 11 dígitos é o CPF de uma pessoa. O painel descarta o campo inteiro: perde o número do processo, mas não guarda o CPF. Se você precisa do número do processo, ele só está na fonte da CGU. Próximo passo: consultar o portal da CGU.

#### Como usar isto na triagem

1. Na ficha, veja se há sanção e de que ente ela vem.
2. Veja se a sanção alcança o Estado ou se é de outro ente (a coluna "alcança" da tela de sancionados).
3. Confira as datas de início e fim.
4. Lembre que uma liminar pode ter suspendido a sanção sem aparecer aqui.
5. Confirme no portal da CGU antes de citar.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

A Controladoria-Geral da União publica os dois cadastros nacionais de sanções, explicados no Capítulo 5. São a fonte das sanções aplicadas fora do Estado do Rio, por órgãos federais, de outros estados e de municípios.

### 11.1 Como é coletado

O Portal da Transparência oferece um arquivo por dia para cada cadastro, sem login. O coletor (`tools/doerj_cgu.py`) roda no cron logo depois do SIGA. O arquivo do dia dá erro 403 até ser publicado, então o coletor tenta o de hoje e volta até 7 dias. O arquivo só é aceito se for um zip válido, com o cabeçalho esperado e um número mínimo de linhas; senão, ficam os dados anteriores. O zip é apagado do servidor logo após a carga.

**Primeira carga** (25/11/2026): CEIS com 23.568 registros e CNEP com 1.856, em 2,5 segundos.

### 11.2 Como liga às contratadas

- **Empresa sancionada:** pela raiz do CNPJ.
- **Sócio sancionado:** pessoa física no cadastro com o mesmo nome **e** o mesmo CPF mascarado de um sócio na Receita, e só se o sócio tem poder de administração (Capítulo 4).
- **Alcance:** cada sanção é classificada como "alcança o Estado" ou "de outro ente" pela categoria, pela abrangência informada e pelo órgão que a aplicou (Capítulo 5).

### 11.3 O cuidado com o CPF

A CGU publica o CPF completo das pessoas físicas sancionadas. O painel grava só o CPF mascarado da Receita. A conferência em produção achou 1 sanção, em 9.037, com o CPF completo escondido no número do processo, gravada na primeira carga. A função `sem_cpf()` passou a descartar qualquer campo que contenha o CPF, e a tabela foi recarregada, com zero restantes.

> **Exemplo.** Uma sanção fictícia traz no campo "processo" o texto "PA 123/2024 – interessado 12345678901". O número de 11 dígitos é o CPF da pessoa sancionada. O painel descarta esse campo inteiro: perde o número do processo, mas não guarda o CPF.

### 11.4 Limites

- **Liminar não aparece.** Uma decisão judicial que suspende a sanção não consta do CEIS (catálogo, T07). O painel pode mostrar como vigente uma sanção suspensa na Justiça.
- **O alcance depende do que o órgão informou.** Se a abrangência foi registrada errado na origem, a classificação herda o erro.
- **Data do arquivo.** Numa semana sem publicação da CGU, o painel fica com o último arquivo bom, de até 7 dias antes, ou com o anterior a ele.

## 12. Fonte: TSE (prestação de contas eleitorais)

### Em palavras simples: as doações eleitorais do TSE em uma página

Pense no livro de registro de uma festa de arrecadação, em que cada doador assina com nome, valor e data. O Tribunal Superior Eleitoral (TSE) publica um livro assim para cada eleição. O painel o compara com a lista de sócios das empresas contratadas. A pergunta que o leitor tem ao chegar aqui é: **algum sócio desta empresa doou a um candidato, e já era sócio quando doou?**

#### Por que isso importa

Doar a candidato é legal para pessoa física. Mesmo assim, a coincidência pode indicar que a empresa tem interesse em quem decide contratos: vários sócios que doam juntos ao mesmo candidato, por exemplo, foi uma forma conhecida de contornar a proibição de doação por empresa. Também pode ser só cidadãos que apoiam um candidato, até uma família inteira. A tela não diz qual das duas é verdade. Mostra onde começar a procurar.

#### O que isto não é, não prova e não cobre

- **Não entra no score.** Doação eleitoral fica fora da pontuação e do nível de risco.
- **Não prova irregularidade.** O indício aponta uma coincidência que merece conferência.
- **Não cobre eleição municipal.** Prefeito e vereador não contratam pelo Estado. O recorte é de eleições gerais do Rio.
- **Não sabe a renda de ninguém.** Por isso não há indício de doação acima da capacidade.
- **Em 2026, o CPF do candidato não vem.** O indício D não vale para esse ano.
- **Os dados de 2026 ainda mudam.** O TSE continua atualizando a prestação de contas.
- **Não é automática.** A carga é feita à mão, no computador local, a cada eleição fechada.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| TSE | Tribunal Superior Eleitoral |
| Prestação de contas | O relatório que cada candidatura entrega com receitas e despesas |
| Doador originário | Quem deu o dinheiro ao partido que depois o repassou ao candidato (até 2014) |
| Sócio | Pessoa que faz parte do quadro da empresa |
| CPF mascarado | O CPF com parte dos dígitos escondida, como a Receita publica |
| Homônimo | Pessoa diferente com o mesmo nome |
| `sim`, `depois`, `incerto` | A pessoa já era sócia na data da doação, entrou depois ou não dá para saber. Só `sim` vira indício |

#### Onde isto aparece no painel

1. **Ficha da empresa.** A lista de doações ligadas à empresa ou aos sócios, com indícios A, B e D.
2. **Grafo da empresa.** O candidato aparece como nó ligado por linha tracejada (Capítulo 18).
3. **Área interna.** O nome do doador e o valor só aparecem aqui, na área restrita à fiscalização. A ficha pública diz no máximo "doação eleitoral de sócio detectada (ano)".

#### O caminho do dado

![A doação entra na lista quando a pessoa já era sócia na data da doação e fica só como informação quando entrou depois](/assets/manual/cap12-tse.svg)

O TSE publica um arquivo de receitas por eleição. O computador local lê só a parte do Rio, sem baixar o arquivo inteiro, tira o necessário e envia ao servidor. O CPF completo existe só na memória da ferramenta. O que vai para o banco é nome, CPF mascarado, candidato, cargo, resultado, data e valor. O partido não é lido (desde 17/12/2026). **O que pode atrasar:** o TSE atualiza 2026 aos poucos, e a carga é manual: só entra o que alguém recarregou, a cada eleição fechada e a cada edição nova da Receita (Capítulo 6).

#### Exemplo 1: o que dispara

*Fictício.* A Sócia A, de nome e CPF mascarado iguais aos de uma doadora de 2022, entrou na Empresa Alfa em 2019. Ela já era sócia quando doou: a doação entra na lista. Próximo passo: abrir a ficha, ver o candidato e o valor e checar se a empresa tem contrato com órgão ligado a ele.

#### Exemplo 2: a armadilha de leitura, o mesmo nome em outra empresa

*Fictício.* A mesma Sócia A aparece na Empresa Beta, em que entrou em 2023. Ela doou em 2022, antes de entrar. Na Beta, a doação aparece só como informação, sem indício. Ver o nome na lista não quer dizer que a Beta se ligou ao candidato. Próximo passo: olhar a data de entrada da sócia e a data da doação.

#### Exemplo 3: nomes iguais, pessoas diferentes

*Fictício.* Dois doadores se chamam Sócio B, com CPFs diferentes. Se o nome e os 6 dígitos centrais do CPF coincidem com os de um sócio, mas o TSE tem dois CPFs completos diferentes para esse par, o painel descarta o caso. Só pelo nome, haveria acusação indevida de homônimos. Próximo passo: nenhum, porque o caso não entra na lista.

#### Como usar isto na triagem

1. Na ficha, veja se há doação e qual indício (A, B ou D).
2. Confira se o sócio já era sócio na data da doação.
3. Veja se há sobrenome em comum com o candidato: pode ser família.
4. Consulte a prestação de contas no portal do TSE.
5. Lembre que a doação é legal para pessoa física e que o resultado não entra no score.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O Tribunal Superior Eleitoral publica, por eleição, quem doou a cada candidato, quanto e quando, e o resultado de cada candidatura. O painel cruza esses doadores com os sócios das contratadas. O resultado fica **fora do score** e só aparece por inteiro no painel e na área interna (Capítulo 19).

### 12.1 O que o TSE publica (conferido em 26/11/2026)

- Um arquivo de receitas de candidatos por eleição, de 2002 a 2026, no portal de dados abertos do TSE, e um arquivo de candidatos com o resultado (eleito ou não).
- **O CPF do doador vem completo**, com 11 dígitos, em todos os anos conferidos (2010, 2014, 2018, 2022 e 2026).
- **O CPF do candidato vem completo até 2022 e omitido em 2026.**
- Até 2014, empresas podiam doar; o arquivo traz também o *doador originário*, quem deu o dinheiro ao partido que o repassou.

### 12.2 Como é coletado

No computador local, à mão, por `tools/tse_doacoes.py`. Os arquivos do TSE têm de 110 MB a 1,4 GB, mas o servidor deles aceita leitura parcial (pedido com *Range*): a ferramenta lê só o índice do zip e o arquivo do Rio de Janeiro, de 1 a 3 MB, sem baixar o resto nem gravar em disco.

**Recorte.** Eleições gerais de 2014 (doação da própria empresa), 2018, 2022 e 2026 (doação de sócios), candidatos do RJ a governador, vice, senador, deputado federal e estadual. Eleições municipais ficam fora: prefeito e vereador não contratam pelo Estado.

**Carga de 26/11/2026:** 1.147 linhas em 337 empresas.

### 12.3 Como casa doador e sócio

1. **Empresa doadora (até 2014):** pela raiz do CNPJ, do doador direto ou do originário.
2. **Sócio doador:** nome igual **e** os 6 dígitos centrais do CPF iguais aos do CPF mascarado de um sócio da empresa. Só pelo nome, 18 a 39 homônimos por eleição seriam acusados; com os 6 dígitos, a medição achou 1 colisão em 35.415 doadores. Se o mesmo par (nome, 6 dígitos) corresponde a dois CPFs completos diferentes no TSE, o caso é descartado.
3. **Era sócio na data?** Pela data de entrada e pelas saídas da linha do tempo: `sim`, `depois` ou `incerto`. Só `sim` vira indício.

**O CPF completo nunca é gravado.** Existe só na memória da ferramenta, para tirar os 6 dígitos e testar a colisão. O que vai ao banco, pela entrada padrão do ssh, é o nome, o CPF mascarado no formato da Receita, o candidato, o cargo, o resultado, a data e o valor. O partido não é lido nem gravado (RF-CGE-2, 17/12/2026): é leitura política e não ajuda a fiscalizar o contrato. O carregador do servidor recusa qualquer sequência de 11 dígitos.

> **Exemplo.** "Maria Souza Ramos" (fictícia) doou a um candidato em 2022 com o CPF 123.456.789-00. O painel guarda `***456789**`. Uma contratada tem uma sócia com esse nome e esse CPF mascarado, que entrou na empresa em 2019. A doação é de quem já era sócia: entra na lista. Se a sócia tivesse entrado em 2023, a doação apareceria só como informação.

### 12.4 Limites

- **2026 ainda muda.** O TSE continua atualizando a prestação de 2026; a carga tem de ser refeita quando fechar.
- **2026 sem CPF do candidato.** O indício D (candidato sócio de contratada) não vale para 2026: só pelo nome seria fraco demais.
- **Renda do doador.** A lei limita a doação a 10% dos rendimentos do ano anterior, mas o painel não tem a renda de ninguém. Por isso não há indício de "doação acima da capacidade".
- **Não está no cron.** Recarregar à mão a cada eleição fechada e a cada edição nova da Receita.

# Parte III. O score

## 13. Como o score funciona

### Em palavras simples: como o score decide a ordem da fila

Pense na triagem de um pronto-socorro. Ninguém ali recebe um diagnóstico na porta. A enfermeira confere alguns sinais, cada um vale pontos, e a soma decide a cor da pulseira e quem é atendido primeiro. A pulseira vermelha não diz que a pessoa está doente de uma doença específica. Diz que ela deve ser vista antes. O score do painel funciona assim: soma pontos de sinais e **responde por que esta empresa, ou este contrato, está nesta posição da fila**.

#### Por que isso importa

O painel tem milhares de empresas e dezenas de milhares de contratos. Ninguém consegue olhar todos. O score põe no alto da fila os casos com mais coisas a conferir. Um caso pode estar no alto porque tem sinais de problema. Também pode estar lá por razões inocentes: uma empresa grande, com muitos contratos, junta mais sinais por acaso. O score não diz qual das duas é a verdade. Mostra onde começar a procurar.

#### O que o score não é

- **Não é uma acusação.** Um score alto diz "há coisas a conferir", e a ficha mostra quais.
- **Não é uma nota de qualidade da empresa.** Mede a prioridade de olhar, não o quanto a empresa é boa ou ruim.
- **Não é calibrado.** Os pesos são escolha do projeto e não foram ajustados contra casos já apurados. O capítulo registra isso como crítica do próprio projeto.
- **Não usa inteligência artificial.** É uma soma de pesos escrita no código, e qualquer pessoa pode conferir a conta.
- **Não mistura mais tamanho com risco.** O valor contratado aparece na ficha como contexto e não soma pontos (desde 08/12/2026). Uma empresa grande, sem nenhum outro sinal, deixa de entrar na fila.

Os dados vêm de várias fontes: Diário Oficial, SIGA (compras do Estado), PNCP, Receita Federal e CGU. Cada fator diz de onde veio.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Score | A soma dos pontos dos fatores encontrados, de 0 a 100. Se a soma passa de 100, fica em 100 |
| Fator | Um sinal que o painel procura, como "empresa aberta pouco antes do primeiro contrato" |
| Peso | Quantos pontos vale um fator. Um fator de peso 20 soma 20 pontos quando aparece |
| Nível | Baixo (abaixo de 25), médio (25 a 49) ou alto. Para ser alto, o score precisa de 50 pontos ou mais **e** de convergência: sinais de pelo menos duas das três perguntas, ou uma violação objetiva. Com 50 pontos ou mais sem isso, o nível é médio |
| Grupo | Um conjunto de fatores que medem a mesma coisa em graus diferentes. Dentro do grupo, só o mais grave conta: uma empresa com sanção vigente (30) e sanção antiga (10) soma 30, e não 40, porque as duas falam do mesmo assunto |
| Teto de 100 | O score para em 100 mesmo que os pontos passem disso. A partir de 50 pontos a pontuação já está na faixa alta, então passar de 100 não muda nada. Faixa é só o número; o **nível** (baixo, médio ou alto) olha também as três perguntas |
| Score por empresa | A nota de uma empresa, contada por raiz de CNPJ, ou seja, o conjunto de matriz e filiais |
| Score por contrato | A nota de um contrato publicado no Diário, junto com seus aditivos |
| Fila | A lista de empresas ou de contratos, em ordem de score |
| Falso positivo | O caso em que o analista decide que um fator não se sustenta para aquele alvo, com motivo escrito |
| Em dúvida | Marca provisória do analista: o fator continua contando até haver decisão |
| Confirmado | Conferência em que o analista viu nos documentos que o fator se sustenta. O fator segue no score |
| Inconclusivo | Conferência em que falta documento para decidir. O fator segue no score e a marca não conta contra a regra |
| Precisão por fator | Confirmados ÷ (confirmados + falsos positivos), por fator e por versão das regras, com o intervalo de Wilson; só a amostra sorteada a estima |
| As três perguntas | O jeito de agrupar os sinais: **A. Deveria ter sido licitado?** (fracionamento, emergencial, contratação direta, prazo curto); **B. Quem está por trás?** (sanções, sucessão, sócios, servidores, endereço, situação na Receita); **C. Concentrou ou cresceu demais?** (concentração, escalada, pagamento acima, aditivos, vigência; não mede preço). O **preço** é uma pergunta à parte, sem letra: *Há preço comparável para o mesmo item?* O painel a deixa em aberto, porque o score não compara preço |
| Convergência | Sinais de pelo menos duas perguntas diferentes na mesma empresa ou contrato. Dois sinais da mesma pergunta não convergem |
| Violação objetiva | Um fato verificável, e não uma inferência: na empresa, a sanção vigente que alcança o Estado; no contrato, a empresa sancionada na data da assinatura ou a recontratação emergencial irregular. Com 50 pontos ou mais, basta para o nível alto |

#### Onde isto aparece no painel

1. **Fila de empresas.** Lista as empresas em ordem de score por empresa. O nível aparece com forma e rótulo, além da cor, para quem não distingue cores.
2. **Fila de contratos.** Lista os contratos em ordem de score por contrato.
3. **Fichas.** Na ficha de uma empresa ou de um contrato, cada fator encontrado aparece com seus pontos e o motivo. Logo abaixo, o bloco **As três perguntas** mostra, para cada pergunta, os fatores que a respondem ou a explicação "Nenhum fator encontrado nesta pergunta. O painel não encontrou, nas bases consultadas, um sinal pertencente a este grupo. Essa ausência não encerra a verificação."
4. **Área interna do analista.** Só ali se marca falso positivo ou dúvida.

![A régua do score vai de 0 a 100 e tem três faixas; a conta de uma empresa soma pontos de fatores, e o total de 57 cai em risco alto, com sinais de três perguntas](/assets/manual/cap13-regua-score.svg)

#### Exemplo 1: a conta de uma empresa

*Os nomes e valores abaixo são fictícios, só para ilustrar.*

A Empresa Alfa tem seis coisas a olhar. Tem uma sanção vigente de uma prefeitura de outro estado (15 pontos) e uma sanção antiga, já encerrada (10 pontos). Foi aberta cinco meses antes do primeiro contrato (12 pontos). Fez quatro dispensas de limpeza na mesma unidade, no mesmo ano, e a soma passa do limite (20 pontos). Fica com 60% do valor que uma unidade contratou no ano (10 pontos). E contratou R$ 2,3 milhões, o que aparece na ficha mas **não soma pontos**: é contexto.

As duas sanções são do mesmo grupo, e só a mais grave conta. Fica 15 + 12 + 20 + 10 = **57 pontos**. Os sinais vêm de três perguntas: quem está por trás (sanção, empresa nova), deveria ter sido licitado (as dispensas) e concentrou ou cresceu demais (a concentração). Há convergência, então o nível é **alto**. Isso não diz que houve fraude: diz que há quatro coisas a conferir. O próximo passo é abrir a ficha e ler, fator por fator, a fonte de cada um.

#### Exemplo 2: a armadilha, o tamanho que parece risco

*Fictício.* A Empresa Beta é uma grande fornecedora de combustível. Contratou R$ 12 milhões no Estado e tem contratos com várias secretarias. Antes, esse tamanho somava 10 pontos e a Beta aparecia na fila só por ser grande. Hoje o valor não soma: sem nenhum outro sinal, a Beta nem entra na fila. A ficha dela continua abrindo e mostra os R$ 12 milhões como contexto.

Já a Empresa Gama tem 12 pontos por outra razão: um sócio com nome igual ao de servidor de algum órgão do Estado. Ela entra na fila por um nome a conferir, e não por tamanho. **Quem está na fila está lá por um sinal, nunca por ser grande.** O próximo passo é sempre abrir a ficha e ver quais fatores formam o total.

#### Exemplo 3: pontuação na faixa alta, nível médio

*Fictício.* A Empresa Delta soma 67 pontos: um sócio com nome de servidor do mesmo órgão (25), uma sucessora de empresa sancionada (30) e uma empresa recém-aberta (12). Os três sinais respondem à mesma pergunta: **quem está por trás?** Pelos pontos, seria alto. Mas falta um segundo tipo de sinal, e o nível fica **médio**. A ficha traz a frase: "A pontuação está na faixa alta, mas os sinais respondem a uma pergunta só: o nível fica médio até aparecer um segundo tipo de sinal.".

Se a mesma Delta tivesse também três dispensas somando acima do limite (pergunta A, deveria ter sido licitado), os sinais convergiriam e o nível passaria a **alto**. Se a Delta tivesse uma sanção vigente que alcança o Estado, seria uma violação objetiva, e o nível seria alto mesmo sem outra pergunta. O próximo passo é abrir a ficha, ver em qual pergunta cada fator cai e procurar o que falta para confirmar ou descartar.

#### Exemplo 4: o score sobe sem a empresa fazer nada

*Fictício.* A Empresa Gama estava com 20 pontos, risco baixo. Na semana seguinte, a CGU registrou uma sanção vigente que alcança o Estado (30 pontos), e o painel recalculou: 20 + 30 = 50, risco alto. Aqui basta uma pergunta, porque a sanção vigente que alcança o Estado é uma violação objetiva, um fato verificável, e não uma inferência.

O score também pode descer. Se uma regra for corrigida, empresas que pontuavam por engano saem da fila. Por isso o manual diz a data de cada medição. O próximo passo ao ver uma mudança é abrir a ficha e conferir qual fator entrou ou saiu.

#### Um roteiro em cinco passos

1. Abra a fila e olhe o nível, mas não pare nele.
2. Abra a ficha e leia a lista de fatores: quais são, quantos pontos cada um deu e de onde veio o dado.
3. Veja as três perguntas e o nível: um score alto com sinais de uma pergunta só fica em médio. O valor contratado é contexto e não soma pontos.
4. Para cada fator que parecer sério, vá à fonte primária (publicação no Diário, processo no SEI, registro da CGU).
5. Se um fator não se sustenta naquele caso, o analista pode marcá-lo como falso positivo, com motivo. Se há dúvida, o fator continua contando até a decisão.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

O score é uma **soma de pesos** de 0 a 100. Cada indício encontrado (um *fator*) vale um número de pontos; somam-se os fatores, limitando a 100, e o total define o nível. Não há modelo estatístico nem aprendizado de máquina: a regra é inteira legível e está escrita no código (`Empresas::pontuar`).

### 13.1 Dois scores

|  | Score por empresa | Score por contrato |
| --- | --- | --- |
| Unidade | Raiz de CNPJ | Contrato do Diário com seus aditivos |
| Pesos | `Empresas::PESOS` (25 fatores) | `Empresas::PESOS_CONTRATO` (19 fatores) |
| Pergunta | Esta empresa merece atenção? | Este contrato merece atenção? |
| Ligação | — | Empresa de risco alto ou médio passa 20 ou 10 pontos ao contrato |

O score por contrato herda parte do score da empresa (fatores `empresa_alto` e `empresa_medio`). O catálogo de indícios registra o efeito colateral: os mesmos fatores contam duas vezes, na empresa e no contrato (tipologia T19).

### 13.2 Grupos: só o mais grave conta

Alguns fatores medem a mesma coisa em graus diferentes. Dentro de um grupo, só o de maior peso entra na soma (`Empresas::fatoresQueContam` e `GRUPOS_CONTRATO`):

| Score | Grupo, do mais grave ao menos grave |
| --- | --- |
| Empresa | Sanção: vigente 30, condenada pela Lei 12.846 25, de outro ente 15, anterior 10 |
| Empresa | Sucessão: sucessora de sancionada 30, sucessão 15 |
| Empresa | Sócio servidor: do mesmo órgão 25, do Estado 12, ex-servidor 6 |
| Empresa | Valor (contexto, peso 0 desde 08/12/2026): R$ 10 milhões ou mais 0, R$ 1 milhão ou mais 0 |
| Contrato | Risco da empresa: alto 20, médio 10 |
| Contrato | Contratação direta: emergencial irregular 25, emergencial 15, dispensa ou inexigibilidade 8 |
| Contrato | Valor (contexto, peso 0 desde 08/12/2026): R$ 10 milhões ou mais 0, R$ 1 milhão ou mais 0 |

Os demais fatores somam sem restrição.

### 13.3 Níveis e convergência

`Empresas::nivelRisco` dá a **faixa** pelos pontos: 50 ou mais, faixa alta; 25 a 49, média; abaixo de 25, baixa. O **nível** mostrado vem de `Empresas::nivel`, que só dá "alto" quando a faixa é alta **e** há convergência (versão das regras `regras-fp-9`, de 08/12/2026, decisão 5 do usuário; Ac. 1.798/2024 do TCU, que pede indícios convergentes):

- sinais de pelo menos **duas perguntas diferentes**, ou
- uma **violação objetiva**: na empresa, `sancao_vigente`; no contrato, `sancionada_na_assinatura` ou `emergencial_irregular`.

Faixa alta sem isso fica em **médio**. Médio e baixo continuam pelos pontos. `empresa_alto` e `empresa_medio`, no contrato, seguem o nível novo da empresa. Os cortes e o mapa de perguntas são escolha do projeto. Na tela, o nível aparece com forma e rótulo, além da cor, para quem não distingue cores, e a ficha mostra o bloco **As três perguntas**.

| Pergunta | Fatores da empresa | Fatores do contrato |
| --- | --- | --- |
| A. Deveria ter sido licitado? | `fracionamento`, `dispensa_em_serie` | `emergencial_irregular`, `dispensa_em_serie`, `emergencial`, `contratacao_direta`, `prazo_curto`, `proposta_unica` |
| B. Quem está por trás? | `sancao_vigente`, `condenada_lei_12846`, `sancao_outro_ente`, `sancao_anterior`, `socio_sancionado`, `sucede_sancionada`, `sucessao`, `servidor_mesmo`, `servidor`, `ex_servidor`, `socio_mesmo_orgao`, `contato_mesmo_orgao`, `recem_aberta`, `capital_irrisorio`, `concorrente_ligado_dono`, `concorrente_ligado_contato`, `situacao`, `heterogeneo` | `sancionada_na_assinatura`, `concorrente_ligado_dono`, `concorrente_ligado_contato`, `empresa_alto`, `empresa_medio` |
| C. Concentrou ou cresceu demais? (na empresa, fatia grande ou crescente da unidade; no contrato, cresceu além do previsto) | `concentracao`, `escalada` | `pago_acima`, `aditivo_apos_fim`, `muitos_aditivos`, `prorrogacoes_curtas`, `vigencia_longa` |
| Sem pergunta (contexto e qualidade de dado) | `valor_alto`, `valor_medio`, `cnpj_divergente` | `valor_alto`, `valor_medio`, `rescindido` |

Uma empresa, ou um contrato, cujos fatores que contam somam 0 pontos e que não tem fator descartado nem em dúvida **não entra na fila**: é o caso de quem só tem o valor. A ficha continua abrindo e mostra o valor do SIGA. Na fila de contratos, a ordem é pontos, depois valor do SIGA, depois a última publicação.

> **Exemplo: a conta de uma empresa fictícia.**
>
> | Fator encontrado | Pontos | Pergunta | Conta? |
> | --- | --- | --- | --- |
> | Sanção vigente de uma prefeitura de outro estado (`sancao_outro_ente`) | 15 | B | Sim, é a mais grave do grupo |
> | Sanção anterior, já encerrada (`sancao_anterior`) | 10 | B | Não, mesmo grupo e menos grave |
> | Aberta 5 meses antes do primeiro contrato (`recem_aberta`) | 12 | B | Sim |
> | 4 dispensas de limpeza na mesma unidade, no mesmo ano, somando acima do limite (`fracionamento`) | 20 | A | Sim |
> | 60% do valor de uma unidade no ano (`concentracao`) | 10 | C | Sim |
> | R$ 2,3 milhões contratados (`valor_medio`) | 0 | sem pergunta | Aparece na ficha, não soma |
>
> Total: 15 + 12 + 20 + 10 = **57 pontos**, faixa alta, com sinais de três perguntas: **risco alto**. A empresa vai para o topo da fila. Nada disso diz que houve fraude: diz que há quatro coisas a conferir, e quais são.

### 13.4 Quem entra na fila

- **Empresas** com CNPJ de origem confiável (o CNPJ "aproximado" fica fora) e contrato lido no Diário ou registrado no SIGA. Em 26/11/2026: 5.020 empresas na fila, 1.502 delas só no SIGA.
- **Ficam fora:** entes públicos (natureza jurídica começada por 1), como uma universidade estadual contratada por outro órgão. Consórcios ficam na fila, mas não pontuam por recém-aberto nem por sucessão.
- **Contratos** do Diário com contratada de CNPJ confiável, de todo o governo. Em 25/11/2026: 42.747 contratos avaliados.

### 13.5 Os números mudam

O score é recalculado quando muda a edição da Receita, a extração do SIGA, o Diário, os vínculos, os sócios, os pesos ou a versão das regras (`Empresas::riscosEmCache`). Uma empresa pode subir porque recebeu uma sanção hoje, ou descer porque uma regra foi corrigida. Por isso toda medição neste manual vem com data. Exemplos da evolução das empresas de risco alto: 14 na primeira versão (25/11), 24 depois das sanções federais com alcance, 50 depois do fracionamento e do fornecedor heterogêneo, 39 depois das calibragens de 26/11, 44 com a cobertura do SIGA e 47 com o fator da Lei 12.846.

### 13.6 A decisão do analista vale por caso

- **Falso positivo.** Na área interna, o analista marca que um fator, naquele caso, não se sustenta, com motivo de 15 caracteres ou mais. O fator sai da conta só daquele alvo, fica riscado com motivo, autor e data, e pode ser desfeito; nada é apagado.
- **Em dúvida.** O fator continua contando até a decisão. Dúvida não absolve.
- **Confirmado e inconclusivo (17/12/2026, RF-CGE-4).** O analista também registra o acerto: **confirmado** (conferiu nos documentos e o fator se sustenta) ou **inconclusivo** (conferiu, mas falta documento para decidir). Os dois **mantêm o fator no score**: pontos, nível e posição na fila ficam como estavam, e o fator ganha um selo com motivo, autor, data e a versão das regras. O inconclusivo **não conta contra a regra**. Só o falso positivo tira o fator. Uma nova marcação sobre uma conferência a substitui: a antiga fica revogada, com o motivo "Substituída por nova marcação", e nada é apagado.
- **Regra a revisar.** Quando um fator acumula 3 marcações ativas de falso positivo, o painel o destaca: é hora de estudar se o erro é da regra.

#### Precisão por fator (área interna, `Precisão por fator`)

*Fictício.* Numa amostra de 8 empresas sorteadas em que o fator "recém-aberta" contava, a equipe conferiu os documentos: 6 se sustentaram e 2 eram falsos positivos. A precisão medida é 6 de 8, 75%, e o intervalo de Wilson a 95% vai de 41% a 93%: com só 8 casos, a conta ainda não separa uma regra boa de uma regrinha mediana. Por isso a tela escreve "amostra pequena" quando n é menor que 10.

- **Como se calcula.** Precisão = confirmados ÷ (confirmados + rejeitados), por fator e por versão das regras. Inconclusivo e dúvida ficam fora da conta. O intervalo é o de Wilson, que se comporta bem com poucos casos e com proporção perto de 0% ou de 100% (o intervalo normal falha aí).
- **Só a amostra estima.** O sorteio ordena os casos em que o fator conta hoje por uma semente fixa (SHA-1 da semente com a chave do caso), sem olhar a ordem da fila; a mesma semente refaz a mesma lista. Marcações avulsas, feitas fora de uma amostra, aparecem na tabela, mas ficam em colunas separadas: só se marca o que chamou a atenção, então a conta delas é otimista.
- **O que a precisão não é.** É a taxa de acerto do fator nos casos conferidos, não prova de irregularidade de ninguém. Ela é a condição para rever pesos (RNF-CGE), mas não muda nenhum peso, limite ou fila. Em 17/12/2026 a tela estreou sem conferências registradas: a primeira medição vem da primeira amostra.

### 13.7 O que o score não é (críticas registradas pelo próprio projeto)

- **Não é calibrado.** Os pesos não foram ajustados contra casos já apurados (aberto A5). No teste contra os casos da CGE-RJ, contratos dos processos apontados pela ação coordenada de 2026 tinham risco médio ou alto em 6,4% dos casos, contra 4,3% nos demais: ganho pequeno, e a amostra é enviesada (`docs/indicios/cge-rj.md`).
- **Resolvido em 08/12/2026: tamanho não soma mais.** `valor_alto` e `valor_medio` não são indício de fraude; nenhuma fonte trata valor alto como tal (catálogo, T18). Pesam 0 e aparecem como contexto (decisão 3 do usuário). `cnpj_divergente` e a herança `empresa_alto`/`empresa_medio` no contrato continuam na soma por ora.
- **Convergência exigida para o nível alto (08/12/2026).** O TCU exige indícios convergentes (Ac. 1.798/2024). Desde `regras-fp-9`, o nível alto pede fatores de pelo menos duas perguntas ou uma violação objetiva (decisão 5 do usuário, `docs/indicios/README.md`). A conferência dos efeitos no topo da fila em produção ainda não foi feita: este manual não registra contagens novas de risco alto até essa medição.

## 14. Fatores do score por empresa

### Em palavras simples: os fatores de uma empresa em uma página

Imagine o pedido de um empréstimo no banco. O gerente confere uma lista: a pessoa tem nome sujo? Abriu a conta ontem? Pediu várias vezes pouco antes? Cada item da lista é um sinal. Nenhum, sozinho, prova que a pessoa não vai pagar, e cada um tem uma explicação inocente possível. Os fatores do score por empresa são essa lista, aplicada a quem contrata com o Estado. Este capítulo responde: **por que esta empresa ganhou pontos, e o que cada ponto quer dizer?**

#### Por que isso importa

Cada fator nasce de uma regra da lei ou de um padrão que auditorias já apontaram: sanção, sociedade com servidor, empresa criada pouco antes de contratar, compras divididas para fugir de licitação. Mas cada fator também tem um jeito de aparecer sem haver problema: a empresa reorganizada por razões legítimas, o sócio que só tem o mesmo nome de um servidor, a empresa que fechou depois de cumprir todos os contratos. O painel tenta evitar esses casos com proteções. Ainda assim, o fator só diz onde olhar.

#### O que estes fatores não são

- Não provam fraude e não dizem que alguém agiu de má-fé.
- Não são todos igualmente fortes: uns vêm direto da lei (sanção vigente), outros são critério do projeto (sucessão sem sanção, ex-servidor, valor).
- Não usam dado pessoal sensível: o sócio com nome de servidor é sempre "nome igual", nunca "é o servidor".
- Os fatores de valor (alto e médio) medem tamanho. Não são indício de nada.

Os dados vêm da Receita Federal (sócios, endereço, abertura, situação), do Diário Oficial, do SIGA (compras do Estado) e da CGU (sanções).

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Raiz de CNPJ | Os oito primeiros números do CNPJ, iguais na matriz e nas filiais. O score é por raiz |
| Sanção vigente | Punição que ainda vale e que impede contratar com o Estado |
| Sucessão | CNPJ novo com os mesmos donos ou o mesmo endereço, que começa a contratar quando o antigo para |
| Dispensa | Contratação sem licitação, em casos que a lei permite |
| Fracionamento | Dividir uma compra em várias dispensas pequenas, cada uma abaixo do limite, que juntas chegam a ele. Só soma o que é do mesmo ramo (limpeza com limpeza, não limpeza com alimentação) |
| Ramo | A área do objeto do contrato (limpeza, saúde, alimentação, obras...). Vem de palavras do texto do objeto. Objeto genérico, como "pedido de empenho", não tem ramo |
| Não avaliável | Quando falta o dado para decidir (por exemplo, ano sem limite de dispensa conhecido). Não é "limpo": só quer dizer que o painel não consegue avaliar |
| Situação cadastral | O estado do CNPJ na Receita: ativa, baixada, inapta, suspensa ou nula |
| Concentração | Uma empresa ficar com 50% ou mais do valor que uma unidade contratou no ano |
| Falso positivo | Fator que apareceu, mas não se sustenta naquele caso |

#### Onde isto aparece no painel

1. **Fila de empresas.** O total de pontos e o nível.
2. **Ficha da empresa.** A lista dos fatores que contaram, com os pontos de cada um e o detalhe do motivo. Nos grupos (sanção, sucessão, sócio servidor, valor), só o mais grave aparece contando.

![Quatro fatores com um caso que dispara e um parecido que não dispara: sanção, empresa recém-aberta, situação na Receita e fracionamento](/assets/manual/cap14-dispara-nao-dispara.svg)

#### Como ler os fatores, em quatro famílias

1. **Sanção e sucessão.** Respondem: a empresa tem impedimento de contratar, ou é a antiga empresa impedida com outro CNPJ? São os fatores de maior peso (até 30).
2. **Pessoas e vínculos.** Respondem: algum sócio é sancionado, tem nome de servidor, ou há ligação com outras contratadas do mesmo órgão?
3. **Situação da empresa.** Respondem: a empresa foi aberta pouco antes do primeiro contrato, ou estava com o CNPJ irregular quando contratou?
4. **Padrão de compra.** Respondem: as compras foram divididas, concentradas num órgão, escalaram de valor ou cobrem objetos muito diferentes?

#### Exemplo 1: sanção que conta e sanção que não conta

*Os nomes abaixo são fictícios, só para ilustrar.*

**Dispara.** A Empresa Alfa tem sanção do próprio Estado, em vigor. O fator `sancao_vigente` soma 30 pontos.

**Não dispara.** A Empresa Beta foi sancionada por uma prefeitura de outro estado. Em regra, essa sanção não alcança o Estado do Rio. Conta o fator de 15 pontos (sanção de outro ente), não o de 30. Se a Beta tiver as duas, só conta o maior.

O próximo passo, nos dois casos, é abrir o registro na CGU ou no SIGA e ler o alcance da sanção e as datas.

#### Exemplo 2: empresa aberta pouco antes do primeiro contrato

*Fictício.* **Dispara.** A Empresa Gama abriu em março e fez o primeiro contrato em agosto, cinco meses depois: 12 pontos.

**Não dispara.** A Empresa Delta abriu em 2017, mas o primeiro contrato dela é de 2011. A abertura veio **depois** do contrato, então não conta. Esse erro existiu antes da correção e foi corrigido.

Nenhum estudo valida a idade da empresa como sinal sozinho. O próximo passo: ver o que a empresa vendia e se havia outra razão para a abertura recente.

#### Exemplo 3: a armadilha, a empresa que fechou depois

*Fictício.* A Empresa Beta foi baixada na Receita em 2026. Ela cumpriu todos os contratos até 2025 e fechou depois do último. Isso é o fim normal de uma empresa. O fator de situação **não dispara**, porque a baixa veio depois do último contrato.

Já a Empresa Alfa está inapta desde março e foi contratada em junho. Aí a situação irregular começou **antes** do ato: 15 pontos. O que decide é a data. O próximo passo: conferir na ficha a data da situação e a data do último contrato.

#### Exemplo 4: compra dividida

*Fictício.* **Dispara.** A Empresa Alfa fez quatro dispensas de limpeza na mesma unidade e no mesmo ano. Cada uma ficou abaixo do limite, mas somadas passam dele: 20 pontos de fracionamento. A ficha diz o ramo (limpeza), quanto a maior parcela pesa no limite (por exemplo, 97%) e quantos dias passaram entre a primeira e a última. Se a Alfa e a Empresa Beta têm o mesmo dono (sócio nas duas) e as duas contrataram a mesma unidade, no mesmo ano e ramo, as dispensas das duas se somam e as duas recebem o fator, com a frase "junto com" a outra.

**Não dispara.** A Empresa Gama fez só duas dispensas no ano, ou uma dispensa de limpeza e outra de alimentação, que são ramos diferentes e não se somam. Uma dispensa exatamente igual ao limite também não é candidata: a lei fala em valores inferiores. Duas empresas que só dividem telefone ou endereço não se ligam: prédio comercial e escritório de contabilidade dão falso positivo. Compras de material de consumo feitas aos poucos também podem ser normais. O próximo passo, se disparou: abrir as dispensas no SIGA e ler o processo de cada uma, para ver se havia um único planejamento.

#### Sócio com nome de servidor

Esse fator não precisa de exemplo extra porque tem uma regra simples: o painel compara só o **nome**. A Empresa Gama tem um sócio-administrador chamado "Paulo Henrique Duarte", e o Diário nomeou alguém com o mesmo nome. O painel dá pontos e escreve "nome igual". Só a lotação, com CPF, nos autos, diz se é a mesma pessoa. A própria tela mostra quantos CPFs mascarados diferentes têm aquele nome, para lembrar que nome igual não é a mesma pessoa.

#### Um roteiro em cinco passos

1. Abra a ficha e leia a lista de fatores que contaram.
2. Para cada fator, leia o detalhe: de que datas e de que fontes veio.
3. Pergunte qual seria a explicação inocente: reorganização legítima, nome comum, fim normal da empresa, material comprado aos poucos.
4. Confira na fonte primária (Diário, CGU, SIGA, Receita) antes de concluir.
5. Se o fator não se sustenta, o analista pode marcar falso positivo com motivo.

As seções a seguir explicam em detalhe cada fator, com peso, limiar, fundamento legal e proteções adotadas, para quem precisa conferir os números.

Os 25 fatores de `Empresas::PESOS`, agrupados pela tipologia de fraude que sustentam no catálogo de indícios. Para cada um: o que mede, peso, limiar, fundamento com o grau de evidência e a validação (Capítulo 1), falsos positivos conhecidos e a proteção adotada. **Todos os pesos são escolha do projeto.**

### 14.1 Sanções (tipologias T07 e T21)

Detalhados no Capítulo 5. Grupo: só o mais grave conta.

- **`sancao_vigente` — 30.** Sanção vigente que alcança o Estado: inidoneidade, abrangência em todas as esferas ou aplicada pelo próprio Estado (SIGA, CEIS, CNEP) ou inidoneidade e proibição de contratar vigentes no CADIM da ALERJ (desde 18/12/2026). *Fundamento:* Lei 14.133, art. 14, III, e art. 156, §§ 4º e 5º; Código Penal, art. 337-M (lei; validação: nenhuma). *Proteção:* impedimento de outro ente não conta aqui (#7); suspensão aplicada pela ALERJ não impede contrato com o Executivo e só vale como anterior; sanção do SIGA sem fim só conta com status "Vigente" (#8).
- **`condenada_lei_12846` — 25.** Qualquer registro de pessoa jurídica no CNEP, mesmo antigo. *Fundamento:* Lei 12.846, arts. 5º, 6º e 22 (lei; nenhuma). *Falso positivo:* condenação já cumprida; continua fato apurado, e o fator só prioriza.
- **`sancao_outro_ente` — 15.** Sanção vigente de município, outro estado ou da União que, em regra, não alcança o Estado.
- **`sancao_anterior` — 10.** Sanção já encerrada. Mede reincidência; um estudo da UnB usou a punição prévia como atributo de modelo preditivo (catálogo, T07).

### 14.2 Sucessão e sócio sancionado (T08 e T09)

- **`sucede_sancionada` — 30.** Possível sucessora de empresa sancionada: CNPJ novo com o mesmo dono pessoa física ou o mesmo endereço, e a antiga para de contratar quando a nova começa. *Fundamento:* Lei 14.133, art. 14, § 1º, e art. 160; Lei 12.846, art. 14 (lei; nenhuma). *Falsos positivos:* reorganização societária legítima.
- **`sucessao` — 15.** A mesma regra, sem sanção da antiga. *Fundamento:* **nenhuma referência trata a sucessão sem sanção como indício de fraude; é critério do projeto** (catálogo, T09, grau opinião). Manter, reduzir ou tornar contexto é decisão pendente do usuário.
- **Proteções das duas:** "mesmos donos" exige a pessoa física como sócia nas duas empresas, e não diretor ou conselheiro em comum; foi o que tirou Telefônica, Claro, Localiza e Oi da fila (#5). Convivência das duas empresas, ou só telefone em comum, não basta. Consórcio não pontua (#6).
- **`socio_sancionado` — 20.** Sócio pessoa física no CEIS ou CNEP, com mesmo nome e CPF mascarado, **e com poder de administração** (administrador, diretor, presidente, titular, empresário ou gerente). *Fundamento:* Lei 14.133, art. 160. *Proteção:* sócio sem gestão, procurador e qualificação nula não contam (#17). Em 26/11/2026, 1 empresa tinha o fator.

### 14.3 Sócio com nome de servidor (T10)

Grupo: só o mais grave conta.

- **`servidor_mesmo` — 25.** Sócio com nome igual ao de servidor do mesmo órgão que contrata a empresa.
- **`servidor` — 12.** Nome igual ao de servidor de qualquer órgão do Estado.
- **`ex_servidor` — 6.** Nome igual ao de ex-servidor.

*Fundamento:* Lei 14.133, art. 9º, § 1º, e art. 14, IV (agente do órgão e parentes até o 3º grau não podem contratar); TCU, Acórdãos 1.511/2022-Plenário e 7.428/2019-2ª Câmara (jurisprudência; validação: nenhuma). Para ex-servidor **não há vedação geral na lei**, só a quarentena de cargos específicos; o fator é critério do projeto.

*Limites e proteções:* é sempre "nome igual", nunca "é o servidor"; a tela mostra quantos CPFs mascarados diferentes têm aquele nome. O servidor vem das nomeações e exonerações do Diário, que não trazem CPF. Na medição de 25/11/2026, a base era de cargos em comissão publicados em 2026, e "mesmo órgão" compara nomes de órgão. Parentesco não é alcançado: não há base pública.

> **Exemplo.** O sócio-administrador da fictícia Lambda Eventos chama-se "Paulo Henrique Duarte". Em 2026, o Diário nomeou um "Paulo Henrique Duarte" para cargo em comissão na mesma secretaria que contrata a Lambda. O painel dá 25 pontos e escreve "nome igual ao de servidor do mesmo órgão". Só a lotação com CPF, nos autos, diz se é a mesma pessoa.

### 14.4 Licitantes ligados (T11)

- **`socio_mesmo_orgao` — 15.** Dono em comum com outra contratada do mesmo órgão.
- **`contato_mesmo_orgao` — 8.** Mesmo endereço, telefone, e-mail ou grupo societário de outra contratada do mesmo órgão.

*Fundamento:* Lei 14.133, art. 14, V; TCU, Acórdãos 1.798/2024 e 754/2015-Plenário (jurisprudência; validação: fraca). *Limite importante:* a tipologia jurídica exige o vínculo entre concorrentes **do mesmo certame**. Os dois fatores acima são a aproximação (contratadas do mesmo órgão, em qualquer época); os dois abaixo olham o certame de verdade, com os participantes do SIGA (`regras-fp-20`, 09/12/2026).

- **`concorrente_ligado_dono` — 25** (decisão do usuário, 08/12/2026; `regras-fp-20`; pergunta B). A empresa **venceu** item de licitação do SIGA em que disputou o **mesmo item** com outra raiz de CNPJ ligada a ela por **dono em comum** (sócio dono nas duas, a mesma regra de `donoNasDuas`: diretor ou conselheiro em comum é estrutura normal de sociedade anônima e não conta) ou por **sociedade** (uma é sócia da outra). Só licitação com resultado (status Homologado, Homologado Parcial ou Adjudicado, este o resultado das concorrências, tomadas de preços e convites antigos). O detalhe diz quantos itens e licitações ela disputou com a ligada, quantos venceu, a licitação mais recente e o CNPJ da outra empresa; nunca o nome de pessoa. A empresa ligada que perdeu tudo não recebe o fator. Ligadas em itens diferentes da mesma licitação não marcam. Consórcio e consorciada ligados por sociedade são a mesma parte do lado da contratada: desde 17/12/2026 (`regras-fp-22`), o par em que exatamente uma raiz é consórcio (natureza 2151) e o vínculo inclui sociedade não vira fator de rede (`contato_mesmo_orgao`, `concorrente_ligado_dono`, `concorrente_ligado_contato`); a ficha continua mostrando o vínculo.
- **`concorrente_ligado_contato` — 10** (decisão do usuário, 09/12/2026; `regras-fp-21`; antes era contexto, peso 0). Mesma situação, mas o vínculo é só **endereço, telefone ou e-mail**. A conferência de uma amostra de 44 pares mostrou que escritório de contabilidade, prédio comercial e condomínio logístico geram coincidência, e por isso há quatro travas. (1) **Exclusão estrutural:** se uma das duas empresas é sociedade anônima (natureza 2046 ou 2054), empresa pública (2011), economia mista (2038) ou ente público (começada por 1), ou tem capital social de **R$ 100 milhões ou mais**, o par não conta para este fator (o `concorrente_ligado_dono` não muda). (2) **Sócio que não é dono nas duas** (diretor, conselheiro) deixa de ser vínculo de qualquer dos dois fatores; se o par tem esse sócio **e** endereço, telefone ou e-mail, vale pelo contato e o detalhe não cita o sócio. (3) **Sem contar o mesmo vínculo duas vezes:** no score da empresa, este fator forma grupo com `contato_mesmo_orgao` (só o maior, o de 10, conta) e, como antes, com `concorrente_ligado_dono` (só o mais grave conta). (4) No contrato mantém-se o grupo com `concorrente_ligado_dono`; o contrato não tem `contato_mesmo_orgao`.
- *Fundamento:* Lei 14.133, art. 14, V e art. 155, IX e XI; Código Penal, art. 337-F (citado de memória); OCP/Cardinal R032 e R033 (jurisprudência e opinião; validação: fraca). *Falsos positivos:* consórcio ou grupo econômico declarado, filial que disputa por conta própria, escritório de contabilidade, prédio comercial ou condomínio logístico. *O que conferir:* ata da sessão e mapa de lances (as ligadas disputaram de fato? uma desistiu para a outra vencer? preços em degrau?).
- *Em palavras simples:* é como dois irmãos que entram no mesmo campeonato de xadrez, sentam na mesma mesa e um deles ganha. Pode ser coincidência, ou os dois terem jogado de verdade; o painel só avisa que a disputa não foi entre desconhecidos. Quando o elo é só o mesmo endereço ou telefone, é como dois vizinhos de prédio no mesmo campeonato: o prédio pode ser um escritório de contabilidade ou um condomínio logístico que abriga dezenas de empresas, por isso esse sinal pesa pouco (10) e não conta para empresa grande, sociedade anônima ou estatal. Para conferir, olhe a ata e os lances. *Falsos positivos:* grupo econômico legítimo que vende coisas diferentes ao mesmo órgão; endereço de contador ou *coworking*; parentes com empresas em cidade pequena.

### 14.5 Empresa de fachada e situação cadastral (T05 e T06)

- **`recem_aberta` — 12.** CNPJ aberto de 0 a 12 meses **antes** da primeira publicação no Diário ou da primeira contratação no SIGA. *Fundamento:* TCU, Acórdão 1.691/2020-Plenário; Lei 12.846, art. 5º, IV, "e" (auditoria; validação: nenhuma). O catálogo registra que nenhum estudo valida a idade da empresa como preditor isolado. *Proteção:* abertura depois do primeiro ato não conta; antes da correção, uma empresa aberta em 2017 com contrato de 2011 pontuava (#18). Consórcio não conta.
- **`capital_irrisorio` — 10** (decisão do usuário, 08/12/2026; `regras-fp-19`). Empresa cujo capital social declarado na Receita é **menor que 1%** do maior contrato do SIGA de R$ 1 milhão ou mais. Só vale para sociedade empresária (natureza jurídica começada por 2) e deixa de fora cooperativa (2143), consórcio (2151), empresa pública (2011), sociedade de economia mista (2038), sociedade simples (2232 e 2240) e sociedade unipessoal de advocacia (2321), que operam com capital simbólico. Capital nulo ou zero é dado ausente e não marca; contrato cancelado ou rejeitado não conta. O detalhe mostra o capital, o contrato (código e data do SIGA) e o percentual. *Em palavras simples:* é como alguém com R$ 5 mil no bolso assinar a compra de uma casa de R$ 2 milhões: pode ter uma boa explicação (o capital é antigo, ou o valor do SIGA é de uma ata de vários anos), mas vale perguntar como se garantiu o cumprimento. *Fundamento:* Lei 14.133, art. 69, § 4º (o edital pode exigir capital mínimo de até 10% do valor estimado, mas não é obrigatório); TCU, Acórdão 1.691/2020-Plenário (auditoria; validação: nenhuma). Em 08/12/2026, 102 empresas tinham capital abaixo de 1% do maior contrato de R$ 1 milhão ou mais (18 abaixo de 0,1%; conta refeita por `tools/medicoes.py capital`). Pergunta B; fica sozinho, fora de grupos. *Falsos positivos:* o capital é o de hoje, não o da proposta; o "valor total" do SIGA pode ser valor estimado de ata ou contrato plurianual; o que conferir é capital e patrimônio líquido na data da proposta (balanço exigido no edital, art. 69).
- **`situacao` — 15.** Situação baixada, inapta, suspensa ou nula na Receita, **só se começou até a data de referência**: a mais recente entre a última publicação no Diário, a última contratação no SIGA e o menor entre hoje e o maior fim de contrato. *Fundamento:* regra do projeto Serenata de Amor (licença MIT), que só marca situação anterior ao gasto (auditoria; nenhuma). *Proteção:* a baixa depois do último contrato é o fim normal da empresa (#13; de 368 para 69 empresas). Sem data da situação, conta, e o detalhe avisa.

### 14.6 Padrões de compra no SIGA (T01 a T04)

- **`fracionamento` — 20.** Três ou mais dispensas por valor da mesma empresa, na mesma unidade, no mesmo ano, regime e **ramo do objeto**, cada uma **abaixo** do limite, que somadas **chegam** a ele (soma em centavos inteiros; uma linha igual ao teto não é candidata e uma soma exatamente igual ao teto pontua). Entram "Pequenas Compras", "Dispensa de Licitação" e a dispensa eletrônica da Lei 14.133; ficam fora "Dispensa - Especial", inexigibilidade e emergencial (`Empresas::fatoresSiga`). Obra tem o limite de obras (art. 75, I); os demais ramos, o de compras e serviços (art. 75, II). Objeto genérico, sem ramo, fica fora (a lei soma por mesmo ramo de atividade, art. 75, § 1º, II). Ano sem limite conhecido (Lei 14.133 depois de 2026) fica fora como "não avaliável". **Fornecedores ligados:** raízes com sócio em comum (a mesma relação do `socio_mesmo_orgao`) formam um grupo por unidade, ano, regime e ramo; se o grupo passa e a raiz sozinha não passava, cada raiz recebe o mesmo fator, com o detalhe "junto com <razão social> (dono em comum)". Endereço, telefone e e-mail comuns não ligam. O detalhe diz o ramo, a maior parcela em % do limite e os dias entre a primeira e a última contratação, sem mudar pontos. O `codigo` do SIGA é chave primária, então não há linha repetida a somar duas vezes. *Fundamento:* Lei 14.133, art. 75, § 1º; TCU, Ac. 3.412/2013-Plenário; guia de *red flags* da Open Contracting Partnership (OCP), R011, R049 e R055 (lei; validação: nenhuma). *Falsos positivos:* material de consumo comprado aos poucos; compras de uma ata de registro de preços; obra classificada como compra (corrigido em A2); ramos distintos somados e objeto genérico tratado como compra (corrigidos em 08/12/2026, #25 do registro de falsos positivos). Os grupos ligados só enxergam raízes com vínculo societário já carregado; a contagem em produção ainda não foi medida.
- **`concentracao` — 10.** A empresa fica com 50% ou mais do valor contratado por uma unidade num ano, em unidades com R$ 5 milhões, 10 contratos e 3 fornecedores no ano; inexigibilidade fora, para não pôr concessionárias de luz e água no topo. *Fundamento:* OCP R040 e R050; Fazekas, Tóth e King (2013) (estudo; validação: média). *Falsos positivos:* mercado com um só fornecedor capaz; contrato único muito grande no ano.
- **`escalada` — 10.** Primeira contratação na unidade de R$ 1 a R$ 100 mil e, em outro dia e em até 24 meses, uma de 20 vezes ou mais e de R$ 1 milhão ou mais. *Fundamento:* OCP R052 (opinião; nenhuma). *Proteção:* contratações do mesmo dia são itens do mesmo processo e não contam (#11).
- **`dispensa_em_serie` — 20 (empresa) e 25 (contrato, em 15.2).** Três ou mais "Dispensa - Especial" do SIGA seguidas da mesma empresa, na mesma unidade, em processos diferentes e com o mesmo objeto, de 90 dias a 36 meses uma da outra, com prazo total acima do da emergência (180 + 30 dias na Lei 8.666; 12 meses + 30 dias na 14.133). Usa a mesma cadeia do `emergencial_irregular` (`Empresas::emergencialRecontratado`). O SIGA quase não marca emergencial (322 contratos); a recontratação de seis em seis meses aparece como "Dispensa - Especial". Ficam de fora o ente público (natureza 1xxx), a empresa pública (2011) e a sociedade de economia mista (2038), cuja contratação por dispensa a lei prevê (Lei 8.666, art. 24, VIII; Lei 14.133, art. 75, IX). *Fundamento:* Lei 8.666, art. 24, IV; Lei 14.133, art. 75, VIII; STF, ADI 6890 (lei; validação: fraca, T23). *Medido em 08/12/2026:* 50 pares fornecedor-unidade com três ou mais dispensas seguidas (R$ 1,15 bilhão), entre eles a Empresa S na Fundação Saúde (`docs/indicios/f5-retroativo.md`). *Falso positivo possível:* serviço contínuo contratado por dispensa enquanto a licitação anda, com justificativa no processo; ou dispensa de outro inciso, que o SIGA não distingue.
- **`heterogeneo` — 8.** 20 ou mais contratos em 5 ou mais das 14 áreas de objeto, nenhuma com 70% ou mais. *Fundamento:* OCP R048 e o programa Cardinal, que só calcula a partir de 20 processos (opinião; validação: fraca). *Limite:* a área do objeto vem de radicais de palavra ("medicament" → saúde); "obra" chegou a casar com "mão de obra" (#12). O mínimo era 8 contratos até 26/11/2026 (#16).

### 14.7 Qualidade de dado e materialidade (T18 e T19)

- **`cnpj_divergente` — 5.** O Diário publicou o CNPJ desta empresa com o nome de outra. Indica erro de publicação ou troca de nome; não descreve um modo de fraudar (opinião; nenhuma).
- **`valor_alto` e `valor_medio` — 0 (contexto).** Valor contratado no Estado, pelo SIGA, de R$ 10 milhões ou mais, ou de R$ 1 milhão ou mais. **Não soma pontos desde 08/12/2026** (decisão 3 do usuário): aparece na ficha com o rótulo "contexto, não soma pontos". **Não é indício de fraude:** é critério de prioridade (onde há mais dinheiro, o dano possível é maior). Nenhuma fonte o trata como indício; a literatura usa o valor para ponderar, não para pontuar (catálogo, T18). A empresa que só tem valor não entra na fila; a ficha continua abrindo e mostra o valor.

## 15. Fatores do score por contrato

### Em palavras simples: os fatores de um contrato em uma página

Pense em um contrato de aluguel. Há sinais que merecem uma segunda leitura: foi renovado depois de vencido? Foi fechado sem concorrência? O inquilino pagou bem mais do que o combinado? Um contrato público também pode ser lido assim, do assinar ao encerrar. Os fatores do score por contrato respondem: **por que este contrato está na fila, e o que aconteceu com ele no caminho?**

#### Por que isso importa

O score por empresa olha quem contrata. O score por contrato olha **como** o contrato foi feito e executado: sem licitação, com muitos aditivos, assinado com empresa impedida, com prazo curto para propostas. Cada sinal pode ter uma razão legítima. Uma emergência existe de verdade. Aditivos de reajuste são normais em contratos longos. O painel mostra onde olhar. A conclusão exige ler o processo.

#### O que estes fatores não são

- Não provam irregularidade e não medem se o serviço foi entregue.
- Não medem acréscimo de valor dos aditivos: o painel não soma o aumento de valor dos aditivos (lacuna registrada).
- O fator que repassa o risco da empresa conta duas vezes os mesmos sinais, na empresa e no contrato.
- Os fatores de valor medem tamanho, não problema.

Os dados vêm do Diário Oficial (contratos, aditivos, rescisões), do SIGA (tipo de contratação, valor pago) e do PNCP (prazo de propostas), casados pelo número do processo e pela raiz do CNPJ.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Contrato | O contrato publicado no Diário, junto com todos os seus aditivos |
| Aditivo | Documento que altera um contrato: prazo, valor ou objeto |
| Apostila | Registro de um ajuste simples, como reajuste de preço |
| Vigência | O período em que o contrato vale |
| Contratação direta | Dispensa ou inexigibilidade: contratação sem licitação, nos casos previstos em lei |
| Contratação emergencial | Contratação direta feita por emergência, com prazo máximo curto |
| Mesmo objeto | O que está sendo contratado é a mesma coisa nos dois contratos |
| Prazo de propostas | O tempo, em dias úteis, que as empresas têm para enviar proposta |

#### Onde isto aparece no painel

1. **Fila de contratos.** O total de pontos e o nível de cada contrato.
2. **Ficha do contrato.** Os fatores que contaram, com os pontos e o motivo. Nos grupos (risco da empresa, contratação direta, valor), só o mais grave conta. Cada ficha é de um contrato e de um fornecedor: numa ata de registro de preço com vários fornecedores, cada um tem a sua ficha, a sua revisão e o seu resumo, e marcar um falso positivo num não vale para os outros (chave do contrato com `#` e a raiz do CNPJ, corrigido em 17/12/2026). Um link antigo, sem a raiz, abre a ficha se só um fornecedor tem aquele contrato; se há vários, mostra a página "Esta chave tem N fornecedores" com a lista, e a pessoa escolhe.

![Dois contratos emergenciais da mesma empresa: com o mesmo objeto e 18 meses no total, dispara com 25 pontos; com objetos diferentes, só 15 pontos](/assets/manual/cap15-emergencial.svg)

#### Como ler os fatores, em quatro famílias

1. **Quem assinou.** A empresa estava sancionada na assinatura (30), ou tem risco alto ou médio no score por empresa (20 ou 10)?
2. **Como foi contratado.** Emergencial irregular (25), emergencial (15), dispensa ou inexigibilidade (8), prazo de propostas curto (15).
3. **Como foi executado.** Aditivo depois de vencido (15), pago acima do valor sem aditivo (15), vigência longa (8), muitos aditivos (8), rescisão (5).
4. **Quanto vale.** Contrato de R$ 1 milhão ou mais (5) ou R$ 10 milhões ou mais (10).

#### Exemplo 1: emergencial repetido, a mesma emergência ou outra

*Os nomes abaixo são fictícios, só para ilustrar.*

**Dispara.** O Hospital Z contrata, por emergência, a Empresa Alfa para "serviço de lavanderia hospitalar" por 12 meses. Ao fim, contrata a mesma empresa, por emergência, para o mesmo serviço, por mais 6 meses. São 18 meses, a mesma empresa, o mesmo objeto, a mesma unidade: o prazo passou do limite de 12 meses. Marca `emergencial_irregular`, 25 pontos.

**Não dispara como irregular.** Se o segundo contrato fosse "fornecimento de luvas", seria outra emergência. O contrato fica só com o fator de emergencial (15 pontos). Em 26/11/2026 o fator comparava só a área do objeto e acusou 54 recontratações, quase todas de uma fundação de saúde comprando itens diferentes (insulina, fio de sutura). Foi corrigido no mesmo dia para exigir o mesmo objeto.

O próximo passo: abrir os dois processos e comparar a justificativa da emergência e o objeto.

#### Exemplo 2: aditivo depois do fim

*Fictício.* **Dispara.** O contrato da Empresa Beta com a Secretaria X vencia em 31/03. O aditivo foi assinado em 20/05, 50 dias depois do fim da vigência. Contrato vencido não se prorroga: 15 pontos.

**Não dispara.** O aditivo da Empresa Gama foi assinado dois dias depois do vencimento. O painel dá tolerância de 30 dias, porque a data de fim é lida do texto e atrasos de 1 a 3 dias eram a maioria dos casos. Rescisão também não conta como aditivo.

O próximo passo: ler no Diário as datas de fim e de assinatura.

#### Exemplo 3: a armadilha, pagar acima do contrato

*Fictício.* A Fundação Y firmou um contrato de R$ 100 mil com a Empresa Alfa e já pagou R$ 400 mil. À primeira vista, está pago quatro vezes o valor. Se **não há aditivo publicado**, o fator `pago_acima` dispara: 15 pontos.

Mas se o contrato tem cinco aditivos que aumentaram o valor, pagar mais do que o valor original é normal, e o fator **não dispara**. O painel não soma o acréscimo dos aditivos, então esse caso tem de ser conferido no Diário. O próximo passo: somar os aditivos e comparar com o valor pago.

#### Exemplo 4: prazo curto para propostas

*Fictício.* Uma compra do Hospital Z foi divulgada no PNCP numa segunda-feira e as propostas fecharam na sexta da mesma semana, 4 dias úteis depois. O mínimo da Lei 14.133 para esse caso é de 8 dias úteis: 15 pontos.

Se o prazo fosse de 10 dias úteis, não dispara. A literatura diverge sobre o efeito do prazo curto, e o peso é decisão pendente. O próximo passo: ler o edital e ver se havia urgência declarada.

#### Um roteiro em cinco passos

1. Abra a ficha do contrato e leia os fatores que contaram.
2. Veja de que fonte veio cada um (Diário, SIGA ou PNCP) e as datas usadas.
3. Pergunte qual explicação inocente cabe: emergência real, reajuste anual, aditivo de valor não somado.
4. Abra o processo no SEI e a publicação no Diário.
5. Se o fator não se sustenta, o analista pode marcá-lo como falso positivo, com motivo.

As seções a seguir explicam em detalhe cada fator, com peso, fundamento legal e proteções, para quem precisa conferir os números.

Os 19 fatores de `Empresas::PESOS_CONTRATO`. A unidade é o contrato publicado no Diário com todos os seus aditivos; o SIGA é casado pelo número do processo e pela raiz do CNPJ, e o PNCP pelo processo e pela compatibilidade do objeto ou do valor. **Todos os pesos são escolha do projeto.**

### 15.1 Sanção e risco da empresa

- **`sancionada_na_assinatura` — 30.** A empresa tinha, na data da assinatura (ou, sem ela, da primeira publicação), sanção que impede contratar com o Estado. *Fundamento:* Lei 14.133, art. 14, III, e art. 156; Código Penal, art. 337-M, que pune quem admite ou contrata empresa inidônea (lei; validação: nenhuma). É o fator mais objetivo: compara duas datas. *Na conferência de 25/11/2026*, o topo trazia contratos publicados durante impedimento aplicado pelo próprio órgão contratante e com inidoneidade declarada pelo TCU.
- **`empresa_alto` — 20 e `empresa_medio` — 10.** A contratada tem risco alto ou médio no score por empresa. *Fundamento:* nenhum específico; repassa ao contrato o que já se sabe da empresa (catálogo, T19). Conta duas vezes os mesmos fatores.

### 15.2 Contratação direta e emergencial (T15)

Grupo: só o mais grave conta.

- **`emergencial_irregular` — 25.** Emergencial recontratado com a mesma empresa ou acima do prazo legal. Duas formas: (a) uma cadeia de emergenciais da mesma empresa, na mesma unidade, em processos diferentes, de 90 dias a 36 meses entre um e outro, com o **mesmo objeto** (pelo menos metade das palavras distintivas em comum, medida de Jaccard ≥ 0,5) e prazo total acima de 12 meses + 30 dias (Lei 14.133) ou 180 + 30 dias (Lei 8.666); (b) vigência própria acima desses prazos. Ente público fica fora.
- **`dispensa_em_serie` — 25.** A mesma cadeia, aplicada às "Dispensa - Especial" que o SIGA não marca como emergenciais: três ou mais seguidas, da mesma empresa, unidade e objeto, com prazo total acima do da emergência. Não é violação objetiva. Vale a mesma ressalva do 14.6 (ente público, empresa pública e economia mista ficam fora). Entra no grupo: com o `emergencial_irregular`, conta só o mais grave.
- **`emergencial` — 15.** Contrato marcado como emergencial no SIGA.
- **`contratacao_direta` — 8.** Dispensa ou inexigibilidade no SIGA, e desde 08/12/2026 também o tipo "Lei Fed. 13.979/20 art. 4º - Combate Corona Vírus" (252 contratos). "Pequenas Compras" não conta.

*Fundamento:* Lei 14.133, art. 75, VIII (até 1 ano, vedadas prorrogação e recontratação); Lei 8.666, art. 24, IV (180 dias); TCU, Ac. 1.156/2020-1ª Câmara (refazer o emergencial nas mesmas condições é prorrogação indevida); STF, ADI 6890, julgada em 06/09/2024: a vedação de recontratar só vale para a **mesma** emergência (lei; validação: fraca).

*História do fator (#15).* A contratação emergencial é lícita, e todo emergencial pontuava 15. O fator novo, publicado em 26/11/2026, primeiro comparava as áreas de objeto e acusou 54 "recontratações": quase todas de uma fundação de saúde comprando itens diferentes (insulina, fio de sutura) do mesmo distribuidor. Corrigido no mesmo dia pela ADI 6890 (mesmo objeto, não mesma área), com intervalo mínimo de 90 dias para separar compras paralelas: na conferência do topo da fila, as 57 marcações caíram para 5 segundo o diário de decisões (\`STEPS.md\`) e para 8 segundo o registro de falsos positivos. A diferença entre os dois documentos está apontada para correção.

> **Exemplo.** A fictícia Mu Hospitalar fornece, por emergência, "serviço de lavanderia hospitalar" a um hospital estadual por 12 meses. Ao fim, é contratada de novo, por emergência, para "serviço de lavanderia hospitalar", por mais 6. Prazo total: 18 meses, mesma empresa, mesmo objeto, mesma unidade: `emergencial_irregular`, 25 pontos. Se o segundo contrato fosse de "fornecimento de luvas", seria outra emergência, e não marcaria.

> **Exemplo.** A fictícia Segurança Beta presta vigilância a uma fundação. Em janeiro de 2022, julho de 2022 e janeiro de 2023 recebe três dispensas ("Dispensa - Especial"), de processos diferentes, para o mesmo serviço de vigilância patrimonial. Nenhuma está marcada como emergencial no SIGA, mas são três elos de seis meses, 12 meses no total, acima de 180 + 30 dias: `dispensa_em_serie`, 25 pontos no contrato. Se a fundação mostrar que a licitação do serviço estava em andamento e justificou cada dispensa, o sinal se explica.

### 15.3 Execução do contrato (T16)

- **`aditivo_apos_fim` — 15.** Aditivo assinado mais de 30 dias depois do fim da vigência anterior (sem data de assinatura, vale a de publicação). Contrato vencido não se prorroga. *Proteção:* a tolerância de 30 dias existe porque o fim é lido do texto e casos de 1 a 3 dias dominavam o fator (#9). Rescisão não conta como aditivo. Desde 08/12/2026 (`regras-fp-17`), a comparação é só com o instrumento imediatamente anterior e só se ele tem fim lido: aditivo anterior sem fim impede a comparação (o fim de um instrumento mais antigo pode ter sido prorrogado por ele).
- **`pago_acima` — 15.** Valor pago no SIGA mais de 25% acima do valor do contrato, **sem aditivo publicado**. *Fundamento:* Lei 14.133, art. 125 (acréscimos até 25%). *Proteção:* com aditivos, pagar acima do valor original é normal; um contrato de R$ 174 mil com 5 aditivos e R$ 11 milhões pagos pontuava (#10).
- **`vigencia_longa` — 8.** Vigência, somados os aditivos, acima do máximo do regime: 60 meses na Lei 8.666 (art. 57, II) e na 13.303 (art. 71, conferido de memória, como o próprio código avisa), 120 meses na Lei 14.133 (arts. 106 e 107). O regime vem do SIGA ou, sem ele, é presumido pela data (#14).
- **`muitos_aditivos` — 8.** Cinco ou mais aditivos ou apostilas. *Fundamento:* OCP R064 (opinião). *Falso positivo:* reajustes anuais de um contrato longo são apostilas normais.
- **`prorrogacoes_curtas` — 10.** Três ou mais prorrogações seguidas, cada uma de 7 a 90 dias (o novo fim menos o maior fim conhecido antes; rescisão e instrumento sem fim não contam). A ficha diz, por exemplo, "3 prorrogações seguidas de 30, 30 e 30 dias". Está no mesmo grupo de `muitos_aditivos`: vale só o de maior peso. Peso decidido pelo usuário em 08/12/2026 (`regras-fp-15`). Não é violação objetiva e não entra no score por empresa. *Fundamento:* Lei 14.133, arts. 106 e 107 (a prorrogação é lícita; o que chama atenção é o padrão de esticar o contrato mês a mês). *Falso positivo:* contrato-ponte enquanto a nova licitação termina, retomada de contrato suspenso e obra atrasada por chuva ou desapropriação; extensões de 1 a 6 dias não contam por serem, em geral, data lida com ruído.
- **`rescindido` — 5.** Rescisão publicada. *Fundamento:* nenhum específico; rescisão pode ser a pedido do Estado ou por fim do objeto (catálogo, T19). Está entre os fatores sem fundamento cuja manutenção o usuário ainda vai decidir.

*Lacuna registrada:* o painel não soma o acréscimo de valor dos aditivos; "acréscimo acumulado acima de 25%" é fator proposto, não implementado.

### 15.4 Prazo de propostas (T14)

- **`prazo_curto` — 15.** Menos de 8 dias úteis (menos de 10 quando o PNCP declara todos os itens como serviço, `regras-fp-18`) entre a divulgação da compra no PNCP e o fim das propostas. *Fundamento:* Lei 14.133, art. 55, I, "a" (lei; validação: fraca). A literatura diverge: um estudo húngaro associa prazo excepcional a mais proposta única, e um estudo italiano achou efeito pequeno ou negativo contra casos investigados (Fazekas, Tóth e King, 2013; Decarolis e Giorgiantonio, 2022). O peso de 15 diante dessa evidência conflitante é decisão pendente. Limites no Capítulo 10.

### 15.5 Materialidade

- **`valor_alto` e `valor_medio` — 0 (contexto).** Contrato de R$ 10 milhões ou mais, ou de R$ 1 milhão ou mais, pelo SIGA. Como no score por empresa, não soma pontos desde 08/12/2026: é prioridade por tamanho, não indício de fraude. O contrato que só tem valor fica fora da fila, mas a ficha abre e mostra o valor; na fila, o valor desempata contratos com os mesmos pontos.

### 15.6 Contrato só no SIGA (`regras-fp-12`, 08/12/2026)

O score por contrato parte do Diário. Desde `regras-fp-12`, o contrato que só existe no SIGA (processo e raiz do CNPJ sem par em nenhum contrato do Diário) entra na fila **só se** tiver `sancionada_na_assinatura`, `emergencial_irregular` ou `dispensa_em_serie`, com a etiqueta "só no SIGA". Os acompanhantes que o SIGA permite calcular (`emergencial`, `contratacao_direta`, valor, `empresa_alto` e `empresa_medio`) vêm junto; `pago_acima`, `aditivo_apos_fim`, `vigencia_longa`, `muitos_aditivos`, `prazo_curto` e `rescindido` não se calculam, porque sem o Diário não se veem aditivos. A chave é `siga:` mais o processo e a raiz; a unidade do SIGA faz de órgão e aparece fora da aba Órgãos (não é pasta). A ficha diz "Só no SIGA: sem extrato no Diário". Motivo: no teste retroativo (`docs/indicios/f5-retroativo.md`), o Iebas tinha 11 contratos no SIGA e nenhum na fila de contratos.

### 15.7 Participantes do SIGA no contrato (T11 e T13, `regras-fp-20`, 09/12/2026)

Os fatores abaixo só olham a licitação **ligada ao contrato**: o processo do contrato (para contrato do Diário, o processo do instrumento em dígitos; para contrato só do SIGA, o do próprio contrato) tem de constar em `siga_licitacao_processo`, com status de resultado, e a raiz da contratada tem de ter vencido algum item dela. Sem licitação casada, nenhum dos três é avaliado.

- **`concorrente_ligado_dono` — 25** e **`concorrente_ligado_contato` — 10.** As regras do Capítulo 14.4, contadas só nas licitações do processo do contrato. Pergunta B; formam um grupo.
- **`proposta_unica` — 5** (pergunta A: houve disputa de verdade?). O contrato veio de licitação **competitiva** do SIGA (pregão, concorrência, tomada de preços ou convite; a dispensa eletrônica não, porque já é contratação direta) em que **todo item vencido pela contratada teve um só participante** (uma só raiz de CNPJ). *Fundamento:* OCP/Cardinal R018 (opinião) e Fazekas, Tóth e King (2013), com a proposta única como âncora do indicador (estudo; validação: média). É comum (de 13% a 25% dos itens de pregão), por isso o peso é baixo e só pesa junto com outros sinais. *Limite:* o SIGA só traz participante com CNPJ válido; item disputado também por pessoa física aparece como "um só". *Falsos positivos:* objeto muito específico, mercado pequeno, exclusividade para ME e EPP. *O que conferir:* publicidade do edital, prazo, exigências de habilitação restritivas, pesquisa de preço (edital e ata no SIGA).
- *Em palavras simples:* é como um leilão em que só uma pessoa aparece e leva o prêmio sem concorrência. Muitas vezes é porque ninguém mais vende aquilo; às vezes é porque o aviso do leilão foi pouco divulgado. O painel só diz "veio sozinho"; quem confere é o edital.
- No contrato só do SIGA (Capítulo 15.6), os três são calculados, mas **não fazem o contrato entrar na fila**: ele continua entrando só pelos três fatores do 15.6.

### 15.8 A pergunta, as datas e a ficha em seis etapas (12/12/2026, ampliada em 13/12/2026)

#### Em palavras simples

Quando um contrato tem o sinal "sancionada na assinatura", a ficha deixa de começar pela nota e começa por uma pergunta: **a restrição alcançava a empresa no dia da assinatura?** Logo abaixo vêm as datas em ordem (início da sanção, assinatura, fim da sanção, publicação), com a marca da data que o painel usou e a leitura pela outra data. É como um bilhete de quem fez a triagem: "olhe estas datas, falta ver o ato que definiu os efeitos". Nada disso muda a pontuação: é só a forma de contar a mesma história.

A ficha inteira passou a seguir o mesmo roteiro, em seis passos. Pense num dossiê de obra: primeiro a capa diz qual obra é; depois o engenheiro explica por que aquela obra entrou na lista de vistoria; em seguida vêm as plantas e as medições; depois o custo; depois o diário de ocorrências, com os aditivos; e só no fim o ofício que pede os documentos. A ficha do contrato faz assim: identidade, motivo, fontes, custo, histórico e o que conferir. A vantagem é que o leitor não precisa adivinhar a ordem: cada etapa responde a uma pergunta e a seguinte só faz sentido depois da anterior.

**Roteiro de uso.** (1) Leia a pergunta e as datas. (2) Veja "O que pode mudar a leitura" e "O que pedir primeiro". (3) Use **Conferir documentos** ou **Registrar por que o sinal pode não se aplicar** (o registro de dúvida existente, que não tira o fator da pontuação). (4) Abra o **Resumo para outra pessoa (1 página)** para imprimir ou copiar.

#### Parte técnica

- **Ordem.** A ficha usa `<section class="ficha-etapa">` de 01 a 06, com título ligado por `aria-labelledby`. A ordem é a do HTML; `painel.css` só espaça e mantém a sequência no desktop, no celular e na impressão. A pergunta e as datas continuam antes de "de 100 pontos"; os fatores vêm antes da ficha técnica e do custo; as minutas vêm depois do histórico. A grade de três colunas saiu da ficha. "O que esta ficha não mostra" entrou na ficha completa, com o mesmo texto de limites do resumo.
- **Dado.** O item do contrato passa a levar `sancao_assinatura` (início, fim, assinatura, publicação, data-base, tipo, fonte, órgão e origem), só nos contratos com o fator. Cache antigo sem o campo: a ficha abre como antes. A versão do cálculo ganhou o tag `narrativa-1`, sem mudar pontos nem níveis.
- **Resumo (`?resumo=1`).** Página de uma página com o texto gerado pelo painel (sem nome de pessoa física) e o texto copiável. O analista pode incluir uma **decisão** (pendente de documento, sinal afastado com justificativa, aprofundar análise) com observação de até 1000 caracteres: ela volta na própria página, rotulada como observação humana, e **nada é gravado** (sem banco, sem sessão, sem registro do conteúdo).
- **Resumo da empresa.** Passa a dizer **por que a empresa está na fila** (cada fator, com o detalhe sem nomes de pessoas), as três perguntas e a nota de preço. Sanção sem datas diz "datas não informadas na fonte", nunca "— a —".
- **Pergunta C e preço.** A pergunta C tem texto por escopo e não fala mais em "caro"; o preço é nota à parte, em aberto (o score não compara preço), com remissão à seção Preço de medicamento quando ela existe.

## 16. Falsos positivos, proteções e o banco de indícios

### Em palavras simples: falsos positivos e o banco de indícios em uma página

Pense num detector de metais de aeroporto. Se ele apitasse para qualquer fivela de cinto, ninguém mais acreditaria no apito. Quem cuida do aparelho anota cada apito falso, descobre o motivo e ajusta o aparelho para não errar do mesmo jeito. O painel funciona assim com as empresas: cada alerta que acusa alguém sem motivo é um defeito a corrigir. A pergunta deste capítulo é: **como o painel evita acusar quem não fez nada, e como ele sabe o que cada alerta quer dizer?**

#### Por que isso importa

Um alerta errado pode manchar o nome de uma empresa ou de uma pessoa. Um alerta certo, por outro lado, pode ser o primeiro sinal de um problema real. Por isso o projeto trata o erro como defeito, e não como detalhe. Mesmo assim, nenhum alerta do painel prova nada sozinho: ele mostra onde começar a procurar.

#### O que isto não é

- **Não é uma lista de empresas suspeitas.** O registro fala de regras do painel, não de pessoas. Não tem nome de pessoa física nem CPF.
- **Não é garantia de acerto.** O próprio capítulo lista o que continua aberto: os pesos ainda não foram calibrados com casos apurados de verdade, e alguns prazos irregulares passam sem marca.
- **Não é uma consulta à inteligência artificial que decide.** A IA, quando usada, só ajuda quem analisa. O painel não chama nenhum serviço de IA.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Falso positivo | Um alerta que acusa uma empresa ou pessoa sem que haja motivo. É o "apito" do detector quando só havia uma fivela |
| Falso negativo | O contrário: um problema real que passa sem alerta |
| Registro de falsos positivos | O caderno em que cada erro de regra é anotado, com a data, o motivo e a prova |
| Fator | Cada motivo de alerta do painel, como "sanção vigente" ou "empresa recém-aberta" |
| **Marcar como em dúvida** | Botão do fator, na tela do caso. O analista escreve o que ficou em dúvida (de 15 a 1000 caracteres). O fator **continua contando** nos pontos; quem decide é a equipe da área interna |
| **em dúvida** | O selo que aparece no fator marcado, com o motivo, o autor e a data |
| Nome igual | Quando o sócio de uma empresa tem o mesmo nome de um servidor. Pode ser outra pessoa: o painel avisa e mostra quantos CPFs diferentes têm aquele nome |
| Tipologia | Um tipo conhecido de fraude em contratação pública, como empresa de fachada. O catálogo tem 22 |
| Banco de indícios | O catálogo que diz, para cada fator, a que tipologia ele pertence, em que se baseia e quando pode ser falso |
| **Fundamento** | O trecho que se abre ao lado de cada fator na ficha, com a tipologia, a base, o grau, a validação e **Pode ser falso quando** |

#### Onde isto aparece no painel

1. **Ao lado de cada fator, na ficha da empresa ou do contrato:** o botão **Marcar como em dúvida** e, depois de marcado, o selo **em dúvida**.
2. **Fundamento, também ao lado do fator:** explica de onde vem a regra e, em **Pode ser falso quando**, as situações inocentes que a regra pode confundir.
3. **Na consulta à IA:** o analista prepara um pacote de evidência, cola numa ferramenta de sua escolha e guarda o parecer de volta. No pacote, as pessoas aparecem como "Pessoa A", "Pessoa B".

![Um erro de regra percorre quatro passos: é achado na conferência, registrado no mesmo dia, corrigido e travado por um teste automático](/assets/manual/cap16-ciclo-falso-positivo.svg)

#### Exemplo 1: o CNPJ do órgão no lugar do CNPJ da empresa

*Os nomes abaixo são fictícios, só para ilustrar.*

Num extrato do Diário, o texto cita primeiro o CNPJ da Secretaria X e, depois do nome, o CNPJ da Empresa Alfa. Uma regra apressada pegaria o primeiro número que aparece e trataria o CNPJ do órgão como se fosse o da Alfa. A regra corrigida lê o CNPJ que vem **depois** do nome da empresa. Um teste automático passou a falhar se a regra antiga voltasse.

Próximo passo: ao ver um dado que parece estranho numa ficha, confira o número do CNPJ no próprio extrato do Diário, antes de tirar qualquer conclusão sobre a empresa.

#### Exemplo 2: o sócio que tem o mesmo nome de um servidor (a armadilha de leitura)

*Fictício.* A ficha da Empresa Beta mostra um sócio com o mesmo nome de um servidor do Estado. À primeira vista, parece um servidor que é dono de empresa contratada. Mas o painel marca como **nome igual**, e não como "a mesma pessoa", e mostra quantos CPFs diferentes existem com aquele nome. Se há três CPFs, há três pessoas possíveis, e nada indica que seja a mesma.

A armadilha é ler "nome igual" como "mesma pessoa". O alerta serve para conferir, não para concluir. Próximo passo: compare o CPF mascarado do sócio com o do servidor, na fonte, antes de qualquer conclusão.

#### Exemplo 3: o aditivo logo depois do fim do contrato (dispara e não dispara)

*Fictício.* O contrato da Empresa Gama com o Hospital Z terminou em 1º de março. Em 15 de março, saiu a publicação de um aditivo. Foram 14 dias depois do fim, e o painel tolera até 30 dias, então o fator "aditivo depois do fim" **não dispara**: atraso de publicação é rotina. Se o aditivo só saísse em 15 de maio, 75 dias depois, o fator dispararia.

Se um analista achar que o fator disparou mal, clica em **Marcar como em dúvida** e escreve o motivo. O fator continua contando nos pontos, mas aparece o selo **em dúvida**, com o motivo, o autor e a data. A equipe da área interna decide e, se for erro de regra, o caso entra no registro.

Próximo passo: abra **Fundamento** e leia **Pode ser falso quando**. Se a situação da empresa está lá, o alerta era esperado; se não está, é um caso novo para o registro.

#### Um roteiro em cinco passos

1. Abra o caso e leia o fator que disparou.
2. Abra **Fundamento** e leia a tipologia, a base e **Pode ser falso quando**.
3. Compare essas situações inocentes com o que você vê na ficha.
4. Se a regra parecer ter errado, use **Marcar como em dúvida** e escreva o motivo com cuidado.
5. Se o fator se confirma, vá à fonte primária (a publicação no Diário ou o processo no SEI) para entender o que aconteceu.

As seções a seguir explicam em detalhe as regras do registro, os erros já corrigidos e a estrutura do banco de indícios, para quem precisa conferir os números.

Um falso positivo, aqui, é uma acusação injusta em potencial contra uma empresa ou uma pessoa. O projeto trata cada um como defeito: registra o que o painel acusava, por que era falso, a regra que mudou e o teste automático que impede a volta (`docs/falsos-positivos.md`, pedido do usuário em 25/11/2026).

### 16.1 As regras do registro

1. Antes de mudar peso, fator, limite ou regra de casamento, lê-se o registro e confere-se que a mudança não reabre nenhum caso (`AGENTS.md`).
2. Todo fator novo passa pela **conferência do topo da fila em produção** antes de ser dado por pronto: alguém abre os primeiros casos e confere à mão. Foi essa conferência que achou quase todos os casos abaixo.
3. Todo falso positivo encontrado entra no registro no mesmo dia, com a prova. Sem prova, fica na lista de lacunas.
4. O registro não tem nome de pessoa física nem CPF. Empresa pode ser citada: o caso é sobre a regra.

### 16.2 Os erros de regra corrigidos

| # | Data | Onde | O que mudou |
| --- | --- | --- | --- |
| 1 | 24/11 | CNPJ do extrato | O CNPJ da empresa é o que vem depois do nome dela, e não o primeiro do campo (era o do órgão) |
| 2 | 24/11 | CNPJ pela razão social | Nome sem palavra distintiva não é procurado |
| 3 | 25/11 | CNPJ publicado errado | CNPJ de outro titular não junta a empresa; as duas fichas avisam |
| 4 | 25/11 | Conferência do CNPJ | Aceita abreviação, sigla e mesma marca; palavra genérica não conta |
| 5 | 25/11 | "Mesmos donos" | Só pessoa física sócia nas duas, não diretor ou conselheiro |
| 6 | 25/11 | Consórcios | Não pontuam por recém-aberto nem sucessão; a regra pelo nome nunca tinha funcionado, e passou a usar a natureza jurídica |
| 7 | 25/11 | Sanções federais | Impedimento de outro ente vale 15, não 30 |
| 8 | 25/11 | Sanção na assinatura | Sanção sem data final só conta com status "Vigente" |
| 9 | 25/11 | Aditivo depois do fim | Tolerância de 30 dias |
| 10 | 25/11 | Pago acima | Só sem aditivo publicado |
| 11 | 25/11 | Escalada | A contratação maior tem de ser de outra data |
| 12 | 25/11 | Fornecedor heterogêneo | Radical só no início da palavra; "mão de obra" ignorado |
| 13 | 26/11 | Situação na Receita | Só conta se a irregularidade começou antes do fim da relação com o Estado |
| 14 | 26/11 | Vigência longa | Limite por regime: 60 ou 120 meses |
| 15 | 26/11 | Emergencial | Fator novo, só para a mesma emergência (ADI 6890) |
| 16 | 26/11 | Fornecedor heterogêneo | Mínimo de 20 contratos |
| 17 | 26/11 | Sócio sancionado | Só sócio com poder de administração |
| 18 | 26/11 | Recém-aberta | Só abertura antes do primeiro ato |
| 19 | 26/11 | Lei 12.846 | Subestimação: a condenação em PAR passou de 10 para 25 pontos |
| 20 | 07/12 | CNPJ publicado errado, dia sem SIGA | Sem SIGA novo, a conferência do CNPJ do texto roda com os titulares guardados |
| 21 | 07/12 | CNPJ pelo SIGA | Vínculo automático antigo sai quando o SIGA novo deixa o nome ambíguo |
| 22 | 07/12 | Revisão simultânea | Trava contra gravação simultânea; com falso positivo e dúvida ativos, vale o falso positivo |
| 23 | 07/12 | Prazos: aditivo | Contrato prorrogado por aditivo não aparece vencendo |
| 24 | 07/12 | Prazos: data inconsistente | Conta só como inconsistência, fora das faixas de vencimento |

Todas as datas são de 2026. Cada linha tem, no registro, a prova: o nome do teste automático que falha se a regra antiga voltar.

### 16.3 Proteções desde o desenho

Regras que nasceram para evitar um erro antes que ele acontecesse:

- **Homônimos.** Sócio com nome de servidor é "nome igual", e a tela mostra quantos CPFs diferentes têm esse nome.
- **CNPJ aproximado fora do score.**
- **Mesmo nome com CNPJ no Diário.** O nome sem CNPJ só herda o CNPJ escrito em outra publicação se todas as publicações com CNPJ têm a mesma raiz; dois homônimos com CNPJ diferente ficam de fora.
- **Maioria dos processos no SIGA.** O nome sem CNPJ recebe o CNPJ que aparece em pelo menos 3 dos seus processos e em mais da metade deles, único no topo; empate não confirma.
- **Linha do tempo e doações.** Fora do score, com as proteções dos Capítulos 17 e 19.
- **Sucessão** exige que a antiga pare e a nova comece.

### 16.4 O que continua aberto

- **A5 — pesos não calibrados** com casos apurados. A correção possível é calibrar com casos reais da corregedoria.
- **A7 — prazo curto conservador (serviço comum corrigido em 08/12/2026):** prazos irregulares de serviço especial e obra passam sem marca (falso negativo).
- **A8 — cobertura do SIGA:** resolvido em 26/11/2026, mas as empresas que entraram só pelo SIGA não têm órgão canônico, e os fatores de órgão não disparam para elas.

### 16.5 Consulta à inteligência artificial

Quando o analista não consegue decidir, pode marcar o fator "em dúvida" e preparar um pacote de evidência para colar numa ferramenta de IA de sua escolha. No pacote, as pessoas físicas viram "Pessoa A", "Pessoa B", mantendo as relações; a legenda fica só na tela. O parecer colado de volta fica guardado com a ferramenta e a data. **A IA ajuda, não decide; o painel não chama nenhum serviço de IA.**

*Limites da pseudonimização, registrados:* só se trocam nomes completos (duas palavras ou mais) de pessoas já conhecidas; nome abreviado ("Maria Silva" para "Maria Aparecida Silva") escapa; pessoa que não é sócia e aparece em texto livre escapa; desde 07/12/2026 os casos parecidos de outros alvos vão só com a decisão e a data, sem o motivo, que é texto livre de outro caso; razão social de empresário individual e MEI contém o nome da pessoa e vai como está. A tela da consulta repete esse limite acima do texto. O analista confere o texto antes de enviar. Conferência de 25/11/2026: 40 pacotes, nenhum nome de sócio pessoa física nem CPF.

### 16.6 O banco de indícios

Pedido do usuário em 26/11/2026: o sistema tem de saber o que cada cruzamento significa. O resultado é o catálogo `docs/indicios/catalogo.yml`, com 22 tipologias de fraude em contratação pública. Cada uma traz como o fraudador opera, os sinais, os dados e onde estão, a regra do painel, os falsos positivos, o grau de evidência, a validação e as referências, cada referência marcada como **conferida** (o documento foi aberto e lido) ou não.

**Fontes pesquisadas:** TCU, CGU, Transparência Brasil, Lei 14.133, Lei 8.666, Lei 12.846, Código Penal, STJ, operações do MPRJ, da CGU e da PF, OCDE, Banco Mundial, Open Contracting Partnership, estudos acadêmicos (Fazekas, FMI, Decarolis, UnB, UFF/MPF) e projetos de código aberto (Cardinal, Serenata de Amor e outros), com as licenças registradas.

**Garantia de coerência.** Um programa (`docs/indicios/validar.py`) confere que todo fator do código está em exatamente uma tipologia e gera o arquivo que o painel lê. Assim, ao lado de cada fator, a ficha mostra a tipologia, a base legal, o grau, a validação e "pode ser falso quando", tirados de um só lugar. **O catálogo explica; não pontua.** Os pesos ficam no código.

**O que o catálogo mostra que o painel não tem.** As tipologias com melhor validação na literatura — proposta única, cartel e preço combinado (T12, T13, T17) — dependem de dados dos licitantes perdedores, que nenhuma fonte usada publica. O desvio por intermediárias (T20) depende da prestação de contas das organizações sociais, que não é coletada. Ficam registradas como lacuna ou fora de alcance.

# Parte IV. Análises fora do score

## 17. Linha do tempo societária e coincidências de datas

### Em palavras simples: a linha do tempo societária e as coincidências de datas em uma página

Pense no histórico de um imóvel: quem foi dono, quando mudou de mão, quando foi reformado. Se um terreno foi comprado numa semana e, na semana seguinte, recebeu uma obra pública, vale perguntar por quê. Pode ter sido azar de calendário. A linha do tempo da empresa é esse histórico: junta, numa só linha, o que aconteceu com ela na Receita Federal (abertura, entrada e saída de sócios, troca de endereço) e o que ela fez com o Estado (contratos, licitações, sanções). A pergunta é: **o que mudou na empresa pouco antes de ela começar a contratar com o Estado, ou de ser punida?**

#### Por que isso importa

Uma empresa aberta pouco antes do primeiro contrato, ou um sócio novo que entra pouco antes dele, pode ser sinal de uma empresa criada só para vender ao Estado. Um sócio que entra ou sai logo depois de uma sanção pode indicar uma tentativa de contornar a punição. Mas também há explicações comuns: um negócio novo precisa abrir e contratar de algum jeito, e uma empresa grande troca de diretor o tempo todo. A tela não diz qual das duas é verdade. Ela mostra onde começar a procurar.

#### O que isto não é

- **Não prova nada.** Cada aviso termina em "coincidência de datas, a verificar".
- **Não muda a nota de risco.** Está fora do score.
- **Não mostra a data exata da saída de um sócio.** A Receita publica a data de entrada, mas não a de saída. O painel descobre a saída comparando edições da base, então só sabe que ela aconteceu entre duas edições.
- **Não é público com nomes.** A ficha pública diz só "mudança no quadro societário detectada" ou "saída do quadro societário detectada", sem nome.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Linha do tempo societária | A lista, em ordem de data, dos eventos da empresa na Receita e com o Estado. Na ficha, mostra os 10 primeiros e o resto abre em **Ver os outros** |
| Edição | Uma versão mensal da base aberta da Receita. O painel compara várias edições para ver o que mudou |
| Quadro societário | A lista de sócios e administradores da empresa |
| Coincidência de datas | Dois fatos próximos no tempo, como a entrada de um sócio 60 dias antes do primeiro contrato. É um aviso, não uma conclusão |
| Janela | O prazo máximo entre os dois fatos para o painel avisar: 180 ou 365 dias, conforme a regra |
| Primeiro contrato | O primeiro contrato da empresa com o Estado. Só ele conta, para não acusar a rotina de empresas grandes |
| Ativa | A situação cadastral de uma empresa em funcionamento regular na Receita |

#### Onde isto aparece no painel

1. **Aviso no alto da seção:** "Coincidência de datas não é prova; confira o contexto." Embaixo dele, a lista de coincidências, cada uma com sua data.
2. **Seção "Linha do tempo societária", na ficha da empresa:** o número entre parênteses é a quantidade de eventos. Abaixo, uma frase diz quantas edições da base foram comparadas.
3. **Na ficha pública:** só as frases genéricas, sem nome de sócio, CPF ou qualificação.

![A saída de um sócio é inferida pelo intervalo entre duas edições da base, e a entrada de outro sócio perto do primeiro contrato gera uma coincidência de datas](/assets/manual/saida-de-socio.png)

#### Exemplo 1: sócio novo perto do primeiro contrato

*Os nomes e datas abaixo são fictícios, só para ilustrar.*

A Empresa Alfa assinou seu primeiro contrato com a Secretaria X em 10 de junho. O Sócio B entrou no quadro em 15 de fevereiro, 115 dias antes. Como 115 é menos que 180, o painel mostra a coincidência: "sócio entrou antes do primeiro contrato". Mas isso é só um aviso. Muitas empresas ganham sócios novos justamente porque vão crescer.

Próximo passo: veja se a empresa já existia e vendia para outros clientes, e abra o contrato para ler o objeto e a justificativa da escolha.

#### Exemplo 2: a saída que ninguém viu acontecer

*Fictício.* O Sócio A aparece no quadro da Empresa Beta em agosto e não aparece mais em novembro. A Receita não diz quando ele saiu. O painel registra a saída como "entre as duas edições", e não numa data exata. A regra de sanção avisa quando um sócio entra ou sai até 180 dias depois do início da sanção. Como a saída só é conhecida por intervalo, a data usada é aproximada, e o aviso, quando aparece, pede conferência com mais cuidado.

Próximo passo: lembre que a data da saída não é exata. Consulte a junta comercial para saber o dia certo.

#### Exemplo 3: o diretor de uma empresa grande (a armadilha de leitura)

*Fictício.* A Empresa Gama tem 40 contratos com o Estado e troca de diretor a cada dois anos. Se o painel avisasse sempre que um diretor entra perto de algum contrato, a Gama teria avisos todo ano. Por isso a regra olha só para o **primeiro** contrato. Na Gama, o primeiro foi há dez anos, e as trocas recentes de diretor não geram nenhum aviso.

A armadilha é achar que "a ficha não tem aviso, logo não há nada a ver". Isso só significa que não houve coincidência com o primeiro contrato. Trocas de diretor em empresa grande são rotina e não aparecem como aviso, e tudo o que importa pode estar em outro lugar.

#### Um roteiro em cinco passos

1. Abra a ficha da empresa e vá até **Linha do tempo societária**.
2. Leia o aviso no alto e as coincidências, com as datas.
3. Veja os eventos da lista: quando a empresa abriu, quando cada sócio entrou, quando veio o primeiro contrato.
4. Lembre das limitações: a data de entrada vem da Receita e pode atrasar meses em relação à junta comercial, e a saída é aproximada.
5. Confirme na fonte primária (junta comercial, contrato no SIGA ou publicação no Diário) antes de tirar qualquer conclusão.

As seções a seguir explicam em detalhe como a saída é descoberta, as proteções contra saída falsa e as quatro regras de coincidência, para quem precisa conferir os números.

Para cada empresa, o painel põe numa mesma linha do tempo o que aconteceu com ela na Receita (abertura, mudanças de situação, entradas e saídas de sócios, troca de sede, de natureza e de razão social) e o que ela fez com o Estado (contratos, licitações, sanções). Pedido do usuário, no ar desde 26/11/2026. **Fica fora do score.**

### 17.1 Como a saída de sócio é descoberta

A Receita publica a data de entrada de cada sócio, mas não a de saída (Capítulo 8). O painel compara edições: se a pessoa estava numa edição e não está na seguinte, saiu entre as duas. A mesma lógica é a do Atlas Público, que mostra ex-sócios pelo "último mês em que apareceu no quadro"; nenhum projeto mantido que compare edições foi encontrado na pesquisa de 26/11/2026.

![Como o painel infere a saída de um sócio e marca uma coincidência de datas](/assets/manual/saida-de-socio.png)

No exemplo, o Sócio A aparece até agosto e some em novembro: a saída é registrada como o intervalo entre as duas edições. O Sócio B tem entrada registrada em setembro, dentro da faixa de 180 dias antes do primeiro contrato, e isso gera uma coincidência de datas.

**Edições comparadas:** 16 — 2023-05, 2023-09, 2023-11 e depois trimestrais até 2026-11, mais a 2026-10 completa. A 2023-08, quebrada na origem, foi trocada pela 2023-09. **Resultado em 26/11/2026:** 42.622 eventos, 7.073 saídas em 2.279 empresas e 25.459 entradas.

### 17.2 Proteções contra saída falsa

1. Se a empresa inteira some do arquivo de sócios de uma edição, nenhuma saída é gerada: é falha da edição, não troca de quadro.
2. Se sai um nome e entra outro com o mesmo CPF mascarado na mesma transição, é correção de grafia, não evento.
3. Com uma edição só, nenhuma saída é gerada.
4. Edição com qualquer arquivo inválido é descartada inteira.

**Medido antes de carregar:** 179 saídas (2,5%) são de quem voltou depois à mesma empresa, o que é plausível para diretores; 28 (0,4%) somem numa edição e voltam na seguinte, sem concentração numa edição. Foi aceito como limite conhecido, sem regra nova.

### 17.3 As coincidências de datas

Quatro regras (`Empresas::coincidenciasTempo`), mostradas só no painel e na área interna:

| Coincidência | Janela | Tipologia no catálogo |
| --- | --- | --- |
| Sócio entrou antes do **primeiro** contrato com o Estado | até 180 dias | T05, empresa de fachada |
| Empresa aberta antes do primeiro contrato | até 365 dias | T05 |
| Situação passou a "Ativa" antes do primeiro contrato | até 365 dias | T05 |
| Sócio entrou ou saiu depois do início de uma sanção | até 180 dias | T08, empresa nova para burlar sanção |

**Por que o primeiro contrato.** Numa empresa grande com dezenas de contratos, toda troca de diretor cairia perto de algum. Contar só o primeiro evita acusar a rotina.

**As janelas de 180 e 365 dias são escolha do projeto.** O repositório não registra estudo ou norma que fixe esses números.

**Ficam sem coincidência:** entes públicos (natureza começada por 1).

**Por que fora do score.** Fator novo exige decisão do usuário e registro de falsos positivos; as coincidências ainda não passaram por isso. O texto de cada uma termina em "coincidência de datas, a verificar".

### 17.4 O que a ficha pública mostra

A ficha pública da empresa mostra a linha do tempo cadastral sem nomes: o evento de sócio vira "mudança no quadro societário detectada" ou "saída do quadro societário detectada". Nome, CPF mascarado e qualificação ficam no painel e na área interna.

### 17.5 Limites

- A data de entrada é a da Receita, que pode atrasar meses em relação à junta comercial.
- Troca de diretor em empresa grande é rotina.
- Abertura e situação vêm de uma só edição completa (2026-10); a tarefa semanal só atualiza os sócios.
- A atualização depende do computador local ligado (Capítulo 6).

### 17.6 Sócio em comum com empresa sancionada

Na ficha com sessão, a seção **Sócio em comum com empresa sancionada** lista as pessoas que são sócias da empresa e também de outra empresa que tem sanção (SIGA ou CEIS/CNEP, de qualquer data; ente público fica de fora). A mesma pessoa é a que tem o mesmo nome e o mesmo CPF mascarado; quem não tem CPF não entra, por causa dos homônimos. Cada item conta quando a pessoa entrou nas duas empresas e compara isso com a data da sanção mais grave da outra empresa: consta desde antes, entrou depois, saiu antes, saiu depois ou não se sabe, porque a base só registra saídas a partir de 2023. É contexto: **não dá pontos**, não entra no score nem na fila, e nunca aparece em página pública. Sócio em comum não prova irregularidade: estender uma sanção a outra empresa exige comprovar o propósito de burlar a sanção ou o abuso da personalidade jurídica (Lei 14.133, art. 14, § 1º, e art. 160).

## 18. Vínculos entre empresas e o grafo de relações

### Em palavras simples: vínculos entre empresas e o grafo de relações em uma página

Pense numa árvore genealógica ou num mapa de metrô: você vê de uma vez quem se liga a quem e por qual linha. O grafo da ficha da empresa é um mapa assim. A empresa fica no centro, e ao redor aparecem os sócios, as empresas ligadas a ela, os órgãos que a contrataram, as sanções, às vezes candidatos que receberam doação e, quando houver, os benefícios fiscais e incentivos (Capítulo 28). A pergunta é: **com quem esta empresa tem algo em comum e para quem ela vende?**

#### Por que isso importa

Duas empresas com o mesmo sócio, o mesmo telefone ou o mesmo endereço, que vendem para o mesmo órgão, podem ser um grupo econômico legítimo. Também podem ser concorrentes que combinam entre si, fingindo disputa. A tela não diz qual das duas é verdade. Ela mostra onde começar a procurar.

#### O que isto não é

- **Vínculo não é conluio.** Parentesco ou endereço comum, sozinhos, não provam nada. O TCU exige indícios que apontem na mesma direção.
- **Não mostra concorrentes.** O vínculo que mais importaria, entre empresas que disputaram o mesmo certame, não pode ser visto: o Diário, o SIGA e o PNCP só publicam a vencedora.
- **Não mostra CPF.** O grafo nunca mostra CPF, e a ficha pública só diz "vínculo detectado" e o tipo, sem nome, endereço, telefone ou e-mail.
- **Não é "mesmo dono".** Diretor em comum e uma empresa sócia da outra são vínculos fracos: aparecem, mas não disparam o fator de sucessão.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Vínculo | Algo em comum entre duas empresas contratadas, apontado pela base da Receita: uma pessoa, uma sociedade, um endereço, um telefone ou um e-mail |
| Sócio ou administrador em comum | A mesma pessoa no quadro das duas empresas |
| Sociedade | Uma das empresas é sócia da outra |
| Mesmo endereço, telefone ou e-mail | Os mesmos dados de contato. Se aparecem em mais de 10 empresas da base inteira da Receita, não contam, porque costumam ser de escritório de contabilidade ou *coworking* (espaço de trabalho compartilhado) |
| Raiz | Os oito primeiros dígitos do CNPJ, que identificam a empresa e valem para a matriz e as filiais. O vínculo é sempre entre raízes diferentes |
| Nó | Cada bolinha ou figura do grafo: a empresa, um sócio, um órgão, uma sanção |
| **+N** | Um nó que resume o que passou do limite de figuras. "+3" quer dizer que mais três não couberam |
| **Ampliar o grafo** | Botão que abre o desenho em tamanho maior, onde os nós podem ser arrastados |
| **Reorganizar** | Botão da versão ampliada que volta ao desenho original |
| Sanção tracejada | Uma sanção que já não está vigente; o rótulo diz o tipo e "vigente" ou "não vigente" |

#### Onde isto aparece no painel

1. **Em cima:** sócios e empresas vinculadas. Cada linha diz o tipo do vínculo, e quando o elo é um sócio, a linha passa por ele. No máximo 6 sócios e 8 vinculadas.
2. **No centro:** a empresa, com a forma e a cor do nível de risco (▲ alto, ◆ médio, ● baixo) e, sob o nome, o nível por extenso ("risco alto", "risco médio" ou "risco baixo"). O sócio é um círculo vazado (○), para não se confundir com o círculo cheio do risco baixo.
3. **Embaixo:** os órgãos contratantes (■) e as sanções (▼). No máximo 8 órgãos e 6 sanções.
4. **No lado:** candidatos ligados por doação eleitoral, em hexágono e com linha tracejada. No máximo 4.
5. **No anel externo de cima, quando houver:** benefícios fiscais e incentivos, em retângulo verde. No máximo 4 e um nó "+N". A forma e a legenda distinguem o benefício de uma sanção ou de um sócio.

Além do grafo, a seção **Vínculos com outras contratadas** lista cada empresa ligada, com o tipo de vínculo e o detalhe, que explica quem é o sócio em comum ou qual o contato.

![O grafo da ficha tem a empresa no centro, sócios e empresas ligadas em cima, órgãos e sanções embaixo e candidatos ao lado](/assets/manual/cap18-grafo.svg)

#### Exemplo 1: duas empresas com o mesmo sócio

*Os nomes abaixo são fictícios, só para ilustrar.*

No grafo da Empresa Alfa, uma linha leva ao Sócio A e dele à Empresa Beta, com o rótulo "sócio em comum". Embaixo, a Alfa liga a três órgãos, e uma das ligações é de uma sanção tracejada, já encerrada. Em um olhar, vê-se que a Alfa tem uma "irmã", a Beta, e que já foi punida.

Próximo passo: clique em **Empresa Beta** para abrir a ficha dela, veja se as duas contratam com o mesmo órgão e leia os contratos.

#### Exemplo 2: o endereço do escritório de contabilidade (a armadilha de leitura)

*Fictício.* Quarenta empresas pequenas usam, como endereço, o mesmo escritório de contabilidade. A Empresa Gama é uma delas. Se o painel considerasse esse endereço um vínculo, a Gama ficaria ligada a 39 empresas sem nenhuma relação. Por isso, o endereço que se repete em mais de 10 empresas da base não conta.

A armadilha é o inverso: ver só um vínculo e achar que as empresas são "do mesmo grupo". Um endereço, um telefone ou um e-mail em comum pode ser coincidência de contabilista, não de dono.

Próximo passo: leia o detalhe do vínculo, no painel, e pergunte: é um dado que só aquelas duas empresas usam, ou um dado de prestador comum?

#### Exemplo 3: muitas ligações no mesmo grafo

*Fictício.* A Empresa Delta tem 12 sócios e 15 empresas vinculadas. O grafo mostra 6 sócios e 8 vinculadas, e o que passa do limite vira nós "+N". Clique em **Ampliar o grafo** para ver o desenho maior e arrastar os nós, caso os rótulos estejam encostados. **Reorganizar** devolve o desenho ao original. Nada do que se arrasta fica salvo.

Próximo passo: para ver as empresas ligadas uma a uma, use a lista da seção **Vínculos com outras contratadas**.

#### Um roteiro em cinco passos

1. Abra a ficha da empresa e olhe o grafo, no centro da página.
2. Identifique o que está ligado: sócios e empresas em cima, órgãos e sanções embaixo.
3. Clique numa empresa vinculada e veja se ela contrata com o mesmo órgão.
4. Leia, na seção **Vínculos com outras contratadas**, o tipo de cada vínculo e o detalhe.
5. Confirme nos autos das licitações e nos contratos. Só eles dizem se as empresas disputaram o mesmo certame.

As seções a seguir explicam em detalhe os cinco tipos de vínculo, as proteções e os limites do grafo, para quem precisa conferir os números.

Duas contratadas estão **vinculadas** quando a base da Receita mostra algo em comum entre elas: uma pessoa, uma sociedade, um endereço, um telefone ou um e-mail. Vínculo é o insumo dos fatores de sucessão e de licitantes ligados (Capítulo 14) e aparece desenhado no grafo da ficha.

### 18.1 Os cinco tipos de vínculo

Calculados no computador local por `tools/receita_vinculos.py`, sempre entre raízes diferentes de empresas contratadas:

| Tipo | Regra |
| --- | --- |
| Sócio ou administrador em comum | Mesma pessoa no quadro das duas (nome e CPF mascarado; estrangeiro, só o nome) ou mesmo sócio pessoa jurídica |
| Sociedade | Uma contratada é sócia da outra |
| Mesmo endereço | Mesmo logradouro, número, complemento e CEP; sem número não conta |
| Mesmo telefone | Mesmo DDD e número |
| Mesmo e-mail | Mesmo endereço de e-mail |

**Proteção contra contador e *coworking*.** Um endereço, telefone ou e-mail repetido em mais de 10 empresas na base inteira da Receita não conta como vínculo: costuma ser de escritório de contabilidade, *coworking* ou escritório de registro. O limite de 10 é escolha do projeto (`LIMITE` no programa).

**Vínculo não é "mesmo dono".** Para os fatores de sucessão e de dono em comum, o painel exige a pessoa física como sócia nas duas empresas. Diretor ou conselheiro em comum e uma empresa sócia da outra são vínculos fracos: aparecem, mas não disparam sucessão (falso positivo #5).

**Medição.** 4.028 vínculos entre contratadas em 26/11/2026, depois da cobertura do SIGA.

> **Exemplo.** As fictícias Nu Construções e Xi Engenharia têm o mesmo telefone e o mesmo sócio-administrador. Ambas foram contratadas pela mesma secretaria, em anos diferentes. O painel mostra os dois vínculos e dá a cada uma o fator de dono em comum com outra contratada do mesmo órgão. Pode ser um grupo econômico legítimo que vende coisas diferentes; pode ser concorrência simulada. Só os autos das licitações dizem se as duas disputaram o mesmo certame.

### 18.2 O que cada lugar mostra

- **Ficha pública:** só "vínculo detectado" e o tipo, sem nome de sócio, endereço, telefone ou e-mail (decisão DP-22, 24/11/2026). O arquivo que vai ao servidor para a ficha pública não tem nenhum desses valores.
- **Painel e área interna:** o detalhe que explica cada vínculo (quem é o sócio em comum, qual o contato), enviado ao banco pela entrada padrão do ssh.

### 18.3 O grafo de relações

Na ficha da empresa, o painel desenha um grafo: a empresa no centro e, ao redor, tudo o que está ligado a ela. Foi pedido do usuário e está no ar desde 26/11/2026.

| Posição | O que aparece | Limite de nós |
| --- | --- | --- |
| Centro | A empresa, com a forma e a cor do nível de risco | — |
| Anel de cima | Sócios e empresas vinculadas; cada linha diz o tipo do vínculo; quando o elo é um sócio, a linha passa por ele | 6 sócios e 8 vinculadas |
| Anel de baixo | Órgãos contratantes e sanções (tracejada se a sanção não está vigente) | 8 órgãos e 6 sanções |
| Lateral | Candidatos ligados por doação eleitoral (Capítulo 19), em hexágono e com linha tracejada | 4 candidatos |
| Anel externo de cima, quando há | Benefícios fiscais de ICMS (SEFAZ-RJ) e incentivos deferidos da CPPDE (CODIN), em retângulo verde; o título de cada nó diz a norma, o tipo, o período e o processo | 4 benefícios e um "+N" |

O que passa do limite vira um nó "+N". Uma empresa vinculada é um link para a ficha dela. **O grafo nunca mostra CPF.**

**Etiquetas que se explicam (18/12/2026).** Cada nó diz o que é e quem é no próprio desenho, sem depender do mouse nem da legenda. Sanção: o tipo e, embaixo, "vigente" ou "não vigente" (a palavra "antiga" saiu). Órgão: a sigla (ou o nome, se não houver sigla) e "N contratos ou atas". Empresa vinculada: o nome e, embaixo, o tipo do vínculo (sócio em comum, mesmo endereço e assim por diante); as linhas até ela não levam texto, só o título que aparece ao passar o mouse. Candidato: "candidato a deputado estadual, 2022". Benefício: "benefício · SEFAZ" ou "incentivo · CODIN". A legenda vem antes do desenho, em dois grupos: "Empresas — a forma indica o risco" e "Outros elementos", este com o item "+N: mais itens do mesmo tipo, listados abaixo do desenho". Só texto e apresentação mudaram: nenhum peso, fator ou nível.

**Como é feito.** O desenho é gerado no servidor, com posições fixas, sem biblioteca externa e sem simulação física: a política de segurança do site bloqueia código embutido na página. O botão "Ampliar o grafo" abre a mesma figura maior, onde os nós podem ser arrastados para desfazer sobreposições; "Reorganizar" volta ao desenho original, e nada do que se arrasta fica salvo.

> **Exemplo.** No grafo da fictícia Omicron Serviços, uma linha sai da empresa para a sócia "Pessoa A" e dela para a Pi Logística, rotulada "sócio em comum". Embaixo, linhas ligam a Omicron a três secretarias e a uma sanção tracejada, já encerrada. Em um olhar, o analista vê que a empresa tem uma irmã, para quem vende e que já foi punida.

### 18.4 Limites

- **Vínculo não é conluio.** O TCU exige indícios convergentes; parentesco ou endereço comum sozinhos não provam nada (Ac. 1.798/2024).
- **Sem concorrentes.** O vínculo que mais importa juridicamente, entre concorrentes do mesmo certame, não pode ser visto: o Diário, o SIGA e o PNCP só publicam a vencedora.
- **Uma edição.** Os vínculos vêm da edição completa da Receita usada (2026-10); um sócio em comum que já saiu de uma das empresas aparece na linha do tempo, não como vínculo atual.
- **Casos densos.** Com 6 sócios e 8 vinculadas, rótulos de linhas ainda se encostam na figura ampliada.

### 18.5 Exportar o grafo em texto

Ao lado de **Ampliar o grafo**, a ficha oferece **Baixar JSON** e **GraphML**. São duas formas de levar as mesmas relações para outro programa, sem copiar o desenho à mão.

- **O que vai.** Todos os nós e arestas que o painel conhece para aquela empresa: a empresa, os sócios, as vinculadas, os órgãos contratantes, as sanções, os candidatos com doação em indício, as tomadas de contas e os benefícios fiscais e incentivos. A exportação **não** usa o corte de 6 sócios, 8 vinculadas, 8 órgãos, 6 sanções, 4 candidatos e 4 benefícios do desenho: leva as listas completas. O nó "+N" não aparece. O pedido da CPPDE indeferido ou baixado em diligência fica na lista da ficha, não vira nó de incentivo.
- **O que não vai.** CPF, CPF mascarado e coordenadas do desenho. O nome do sócio vai porque é o elo da relação; o resto é o que a ficha já mostra.
- **Quem abre.** O JSON (`lupalegal.grafo/1`) serve a scripts, planilhas e qualquer programa que leia JSON. O GraphML abre em Gephi, Cytoscape, yEd e ferramentas equivalentes; para Graphviz, converta antes. Cada nó tem `id`, `tipo` e `rotulo`; cada aresta tem `de`, `para`, `tipo` e `rotulo`.
- **Sessão e LGPD.** O download exige a mesma sessão do painel. O nome de sócio e de candidato é dado pessoal: uso restrito à fiscalização (LGPD), como no resto da ficha. O arquivo traz o aviso de que relação é indício para verificação, não prova de irregularidade.

> **Exemplo.** A ficha da fictícia Omicron Serviços exporta um JSON com o nó `empresa-...`, o nó da sócia "Pessoa A" e a aresta "sócio em comum" até a Pi Logística. No GraphML, o mesmo trio abre no Gephi com os rótulos e os tipos; o desenho pode ser reorganizado lá sem perder a relação.

## 19. Doações eleitorais

### Em palavras simples: as doações eleitorais em uma página

Pense numa rifa de bairro: alguém compra muitos bilhetes e, pouco depois, é escolhido para cuidar de uma obra do bairro. Comprar bilhete é direito de qualquer um. Mas, quando as duas coisas aparecem juntas, vale conferir se uma teve a ver com a outra. O painel faz isso com as doações de campanha: cruza o que foi declarado ao TSE (Tribunal Superior Eleitoral) com as empresas contratadas e seus sócios. A pergunta é: **uma empresa, ou os sócios dela, doou a quem depois ficou em posição de favorecê-la com um contrato?**

#### Por que isso importa

Desde 2015, empresas não podem doar a campanhas; só pessoas físicas. Por isso, uma forma conhecida de contornar a regra é a empresa "doar" pelos sócios. Também importa quando um candidato eleito é, ele mesmo, sócio de uma empresa que contrata com o Estado, o que a Constituição proíbe em regra. Mas doar é um direito, e muitos sócios doam por convicção política, sem nenhum interesse em contrato. A tela não diz qual das duas é verdade. Ela mostra onde começar a procurar.

#### O que isto não é

- **Não entra no score.** As doações não mudam a nota nem o nível de risco.
- **Não acusa ninguém.** Todos os textos terminam em "a verificar". O indício é uma combinação de doação com contrato que merece conferência.
- **Não é conclusivo sobre pessoa.** O casamento do doador com o sócio é por nome e 6 dígitos do CPF, e homônimos são possíveis.
- **Não é público.** A ficha pública só diz "doação eleitoral de sócio detectada (ano)", sem nome, valor ou candidato.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| TSE | O tribunal que publica as prestações de contas das campanhas |
| Eleito | O candidato que ganhou a eleição. Doação a quem perdeu não gera o indício A |
| Mandato | O período em que o eleito exerce o cargo: 4 anos, ou 8 para senador |
| Contratação direta | Compra sem disputa: dispensa, inexigibilidade ou emergencial. Aqui há escolha do fornecedor |
| Indício A | Doação a um eleito, seguida de contrato da empresa no mandato dele, com o órgão ligado a ele |
| Indício B | Dois ou mais sócios da mesma empresa doando ao mesmo candidato, na mesma eleição |
| Indício D | Um sócio foi eleito deputado ou senador, e a empresa tem contrato no mandato |
| Pode ser família | Aviso do indício B quando os doadores, ou um doador e o candidato, têm o mesmo último sobrenome |
| Já era sócio | Só conta o sócio que já estava no quadro na data da doação. Quem entrou depois aparece na lista, mas não gera indício |

#### Onde isto aparece no painel

1. **Seção "Doações eleitorais (TSE)", na ficha da empresa:** lista as doações ligadas aos sócios, com o número entre parênteses. Só aparece se houver doações. Embaixo, o aviso "Indício para verificação, não prova; fora do score."
2. **No grafo de relações:** candidatos ligados por doação em indício aparecem de lado, em hexágono, com linha tracejada. Aqui, só até 4 candidatos.
3. **Na página "Como funciona":** a seção "Doações eleitorais (fora da pontuação)" explica os indícios A, B e D.
4. **Na ficha pública:** só a frase genérica, sem nome, valor ou candidato.

![O indício A exige quatro fatos na mesma história: a doação, a eleição, o mandato e o contrato da empresa com a pasta que o eleito chefiou](/assets/manual/cap19-doacao-contrato.svg)

#### Exemplo 1: o indício A (dispara)

*Os nomes abaixo são fictícios, só para ilustrar.*

Em 2022, dois sócios da Empresa Rho doam ao Candidato Y, que é eleito deputado estadual. Em 2024, ele assume a Secretaria X. Meses depois, a Secretaria X contrata a Rho pela primeira vez, por dispensa. O painel aponta o indício A, com o valor doado e o número de doadores.

Próximo passo: abra o processo da dispensa, no SEI, e leia a justificativa. O painel diz "doação não prova favorecimento".

#### Exemplo 2: o mesmo caso, sem indício (a armadilha de leitura)

*Fictício.* A Empresa Sigma recebe contratos da Secretaria X desde 2015, todos os anos. Em 2022, um sócio dela doa a um candidato que se elege e passa a chefiar a Secretaria X. Em 2024, a Sigma assina mais um contrato com a secretaria. Aqui o indício A **não dispara**: o contrato não é o primeiro da empresa com o órgão depois da doação, nem é contratação direta. A Sigma sempre contratou, e a doação não mudou isso.

A armadilha é achar que "tem doação e tem contrato, então tem indício". O painel exige mais: ou o contrato é o primeiro depois da doação, ou foi sem disputa. Sem isso, o dado é só rotina.

Próximo passo: se a ficha mostra a doação mesmo sem indício, leia o histórico de contratos da empresa com o órgão. Se ela contrata há anos, a doação não explica nada.

#### Exemplo 3: o indício B e o aviso de família

*Fictício.* Dois sócios da Empresa Lambda, que já eram sócios, doam ao mesmo candidato na mesma eleição. Os dois têm o mesmo último sobrenome. O painel aponta o indício B e acrescenta o aviso **pode ser família**: pode ser uma família politicamente engajada, e não uma empresa doando por meio dos sócios.

Próximo passo: veja os valores e se o doador é pessoa da família. Em seguida, procure contratos da Lambda no mandato do candidato.

#### Exemplo 4: o indício D

*Fictício.* Um sócio da Empresa Ômega é eleito deputado estadual, e a Ômega tem um contrato que começou no mandato dele. O painel aponta o indício D. O indício liga-se à proibição de parlamentar ser dono ou diretor de empresa que contrata com o poder público, com exceção dos contratos de cláusulas uniformes. Por isso, o primeiro passo é ver que tipo de contrato é.

Próximo passo: abra o contrato e veja se é de cláusulas uniformes (as mesmas para qualquer cliente).

#### Um roteiro em cinco passos

1. Abra a ficha da empresa e vá até **Doações eleitorais (TSE)**. Se a seção não aparece, não há doação ligada.
2. Veja o ano, o doador, o candidato e o valor.
3. Confira se há indício A, B ou D e leia os avisos, como **pode ser família**.
4. Veja no grafo se o candidato aparece ligado à empresa.
5. Vá à fonte primária: o contrato, o processo no SEI e a capa do Diário que mostra quem chefiava a pasta.

As seções a seguir explicam em detalhe o contexto legal, as regras de cada indício e a razão de quase tudo ser restrito, para quem precisa conferir os números.

O painel cruza as doações eleitorais declaradas ao TSE com as empresas contratadas e seus sócios, e aponta três indícios, chamados A, B e D. **Nenhum entra no score.** Doar a campanha é direito; o que o painel aponta é a combinação de doação com contrato, que merece verificação. Todos os textos terminam em "a verificar".

### 19.1 Contexto legal

Desde o julgamento da ADI 4650 pelo STF (2015) e a Lei 13.165/2015, empresas não podem doar a campanhas; só pessoas físicas. A Constituição (art. 54) proíbe deputados e senadores de serem donos, controladores ou diretores de empresa que contrate com pessoa jurídica de direito público, salvo contrato de cláusulas uniformes.

**Honestidade sobre as fontes:** o documento de desenho (`docs/doacoes-eleitorais.md`) registra que os artigos da Lei 9.504/1997 (arts. 24 e 81) e o artigo correspondente da Constituição do Estado foram citados de memória e precisam ser conferidos no texto da lei antes de entrar no catálogo de indícios.

### 19.2 Os três indícios

**D — Parlamentar sócio de contratada.** Candidato eleito a deputado estadual, deputado federal ou senador era sócio da empresa (`era_socio = sim`), e a empresa tem contrato com início no mandato (de 1º de fevereiro do ano seguinte à eleição até o fim do mandato, 4 anos; senador, 8). É o mais objetivo dos três: liga-se diretamente à vedação do art. 54. Governador, vice e suplente aparecem na lista, sem indício. Não vale para 2026, porque o TSE deixou de publicar o CPF do candidato.

**B — Doação em bloco.** Dois ou mais sócios da mesma contratada, que já eram sócios, doam ao mesmo candidato na mesma eleição. É a forma conhecida de contornar a proibição de doação de empresa: a empresa "doa" pelos sócios. *Proteção:* quando dois doadores, ou um doador e o candidato, têm o mesmo último sobrenome, o painel avisa "pode ser família".

**A — Doação a eleito seguida de contrato no mandato.** A empresa (até 2014) ou um sócio que já era sócio doou a um candidato **eleito**, e a empresa assinou contrato no mandato dele, com o órgão ligado a ele:

- governador e vice: qualquer órgão do Executivo, da posse até a posse do sucessor (`Empresas::mandatoGovernador`): de 1º de janeiro do ano seguinte à eleição até 31 de dezembro do 4º ano, para as eleições até 2018; os eleitos em 2022 ficam até 5 de janeiro de 2027, e os eleitos a partir de 2026 tomam posse em 6 de janeiro (Emenda Constitucional 111/2021);
- deputado ou senador: só a pasta que ele chefiou como secretário, no período em que a chefiou (pelas capas do Diário, Capítulo 7).

Para não acusar quem sempre contratou, o contrato só conta se for **o primeiro da empresa com aquele órgão depois da doação**, ou se for **contratação direta** (dispensa, inexigibilidade ou emergencial), onde há escolha do fornecedor.

**Indício C, não adotado.** "Concentração": a parcela das doações de um eleito que vem de sócios de contratadas. É indicador do candidato, não da empresa, e o usuário decidiu não implementá-lo em 26/11/2026.

> **Exemplo (indício A).** Em 2022, dois sócios da fictícia Rho Turismo doam a um candidato a deputado estadual, que é eleito. Em 2024 ele assume uma secretaria; meses depois, a secretaria contrata a Rho pela primeira vez, por dispensa. O painel aponta o indício A, com o valor doado e o número de doadores. Pode ser coincidência, e a doação pode ser pequena; o texto diz "doação não prova favorecimento".

### 19.3 Resultado em produção (26/11/2026)

| Indício | Ocorrências |
| --- | --- |
| D | 2 empresas; nenhum erro de regra na conferência, casos plausíveis para verificação |
| B | 28 grupos em 18 empresas, 13 deles com o aviso de mesmo sobrenome |
| A | 3 empresas: uma doação ao governador eleito em 2018 e duas a deputados estaduais eleitos em 2022 que chefiaram a pasta contratante |

### 19.4 Falsos positivos conhecidos

- **Homônimo do titular da pasta.** O casamento do deputado com o secretário é pelo nome completo; um homônimo exato passaria.
- **Período com lacunas.** Quem saiu e voltou à pasta fica como se tivesse ficado o tempo todo.
- **Doação por convicção.** Doação pequena de sócio por convicção política; o valor aparece, e a gravidade é de quem lê.
- **Família engajada.** No indício B, empresa familiar com família politicamente ativa (aviso de sobrenome).
- **Contrato de cláusulas uniformes.** No indício D, a própria Constituição abre exceção para esse tipo de contrato.

**Proteções comuns:** só conta quem já era sócio na data da doação; ente público e consórcio não recebem indício; casamento por nome e 6 dígitos do CPF, com descarte do ambíguo (Capítulo 12).

### 19.5 Por que quase tudo é restrito

Os nomes de candidatos e eleitos são públicos, mas a combinação "fulano doou a beltrano" é leitura política e envolve dado pessoal do doador. Por isso:

- **Ficha pública:** só a frase "doação eleitoral de sócio detectada (ano)" ou "doação eleitoral da empresa detectada (2014)", sem nome, valor ou candidato. O código nem lê do banco esses campos no modo público.
- **Painel e área interna:** doadores, valores, candidatos, os indícios e os candidatos no grafo, nunca o CPF.

## 20. Indicadores de órgão

### Em palavras simples: os indicadores de órgão em uma página

Imagine um termômetro colocado em cada sala de uma escola. Ele mostra quais salas estão mais quentes e quais estão mais frias. Não diz por que uma sala está quente: pode ser uma febre, mas também pode ser o sol da tarde na janela. Os indicadores de órgão funcionam assim. Cada pasta do Estado (uma secretaria, uma fundação, um instituto) recebe um termômetro, e a pergunta é: **com que frequência esta pasta contrata em situações que merecem uma segunda olhada, e ela divulga os contratos no prazo?**

Há duas telas. **Órgãos** (`/painel/orgaos`) conta, para cada pasta, quantos contratos têm empresa sancionada, empresa de risco, contratação direta ou emergencial, prazo curto para propostas e concentração em poucos fornecedores. **Publicação no PNCP (art. 94)** (`/painel/pncp`) conta quantos dias úteis a unidade levou para divulgar cada contrato no PNCP, o Portal Nacional de Contratações Públicas.

#### Por que isso importa

Uma pasta com muitos contratos nessas situações pode estar com uma rotina frágil de conferência de empresas. Pode ser também que ela compre itens que só poucas empresas vendem, que tenha passado por uma emergência real ou que a sanção da empresa fosse de outro âmbito, ou estivesse suspensa por uma liminar. Do mesmo modo, um contrato divulgado tarde pode ser descuido, pode ser uma publicação em lote ou pode ser um erro de data na origem. A tela não diz qual das explicações é a verdadeira. Ela mostra onde começar a procurar.

**O que estas telas não são.** Não avaliam a gestão do órgão e não provam irregularidade: a tela traz um aviso fixo dizendo isso. A linguagem é de **exposição**, nunca de "risco do órgão". Os dados vêm do Diário Oficial (contratos), das bases de sanção e do PNCP. Nada disso entra no score de empresas ou de contratos: a obrigação de publicar no PNCP é do órgão, não da empresa.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Pasta | O órgão que aparece no Diário como contratante: secretaria, fundação, instituto, procuradoria e semelhantes. Rótulos genéricos e cabeçalhos cortados ficam de fora |
| Contratos avaliados | Os contratos da pasta que o painel conseguiu analisar no período. É a base de todas as porcentagens da linha |
| % com indício | A proporção dos contratos avaliados da pasta que têm algum indício registrado pelo painel |
| % com sanção na assinatura | A proporção de contratos cuja empresa já estava sancionada no dia em que o contrato foi assinado. É o eixo principal e a ordem padrão da lista |
| % direta ou emergencial | A proporção de contratos feitos sem licitação ou em caráter de emergência |
| % prazo curto | A proporção de contratos em que o prazo para receber propostas ficou abaixo do mínimo da lei |
| % nos 5 maiores fornecedores | A parcela dos contratos da pasta que ficou com as cinco empresas mais contratadas |
| Percentil | A posição da pasta entre as outras, de 0 a 100. Perto de 0, entre as menos expostas; perto de 100, entre as mais expostas |
| Mediana das pastas | O valor do meio entre todas as pastas. No radar da pasta aparece tracejada, para comparar. Sob o radar, uma legenda escrita diz a escala (percentil entre as pastas), "área cheia: esta pasta" e "tracejado: mediana das pastas"; os eixos se chamam "Concentração nos 5 maiores fornecedores" e "Empresa de risco alto ou médio" |
| Amostra pequena | Pasta com menos de 30 contratos avaliados. Poucos casos fazem a porcentagem oscilar muito, por isso não há percentil nem comparação |
| Período | Blocos fixos de quatro anos a partir de 2007, mais **Todo o período** |
| PNCP | O portal nacional onde o contrato precisa ser divulgado para valer |
| Dias úteis | Dias de semana sem feriado nacional. Feriado estadual e ponto facultativo não são descontados |
| Até 10 / 11 a 20 / Mais de 20 | Faixas de dias úteis entre a assinatura e a divulgação |
| Antes da assinatura | Contratos que aparecem divulgados antes de serem assinados. É dado inconsistente, quase sempre erro na origem |
| Mediana (dias úteis) | O atraso típico da unidade: metade publicou mais rápido, metade mais devagar |

Uma porcentagem sempre tem uma conta por trás. Se uma pasta tem 400 contratos avaliados e 8 têm empresa sancionada na assinatura, a proporção é 8 ÷ 400 = 2,0%.

#### Como a tela Órgãos está organizada

**Em teste visual (26/12/2026):** o radar desenha rapidamente o contorno já calculado, e as barras revelam a largura já definida. A escala, os números, a comparação com a mediana e os links não mudam. Esse movimento serve para orientar o olhar e não representa evolução temporal, gravidade ou uma nova análise. A tabela permanece como leitura textual. Sem JavaScript, com movimento reduzido e em papel, o mesmo gráfico é estático.

No alto fica o botão **Explorar fluxos de contratação** e, logo abaixo, o aviso fixo de que a tela não avalia a gestão. Depois:

1. **Período.** Pílulas para escolher um bloco de quatro anos ou **Todo o período**.
2. **Ordenar por sanção na assinatura, indício ou contratos avaliados.** Muda a ordem da lista. A barra fina em cada célula compara com a maior da coluna, mas o número está sempre escrito.
3. **Tabela de pastas com 30 contratos avaliados ou mais.** Uma linha por pasta, com o total, o **% com indício** (contratos da própria pasta com risco alto ou médio no score por contrato) e quatro dos cinco eixos: sanção na assinatura, direta ou emergencial, prazo curto e nos 5 maiores fornecedores. O eixo **Empresa de risco** aparece só na página da pasta. Clique no nome para abrir a página da pasta, com o radar de cinco eixos, a tabela de percentis, a evolução por período, os fornecedores mais frequentes e os contratos com empresa sancionada na assinatura.
4. **Amostra pequena.** As pastas com poucos contratos ficam numa lista à parte, sem comparação.
5. **Nota final.** Informa quantos contratos ficaram fora da aba porque a publicação não identifica a pasta com clareza.

![A tela Órgãos em cinco partes: período, ordem, tabela de pastas, amostra pequena e a nota dos contratos que ficam de fora](/assets/manual/cap20-orgaos-tela.svg)

#### Como a tela Publicação no PNCP está organizada

1. **Texto da lei e aviso.** Explica o art. 94 da Lei 14.133 e repete que é indicador do órgão, fora do score. Informa também o universo coberto: só o CNPJ do Estado, sem autarquias e fundações com CNPJ próprio.
2. **Tabela "Por unidade".** Uma linha por unidade, com os contratos divididos nas faixas **Até 10**, **11 a 20**, **Mais de 20** e **Antes da assinatura**, mais a **Mediana (dias úteis)**.
3. **Lista da unidade.** Ao clicar no nome da unidade, abre a lista dos contratos com mais de 20 dias úteis, do mais atrasado ao menos, com o link para o registro no PNCP.

A lei dá 10 dias úteis para a contratação direta e 20 para a licitação. O painel ainda não separa as duas, e por isso destaca só os contratos com mais de 20 dias úteis, que estão fora do prazo em qualquer caso.

![Linha do tempo em dias úteis: até 10 está no prazo, de 11 a 20 só é atraso se a contratação for direta, e acima de 20 é atraso em qualquer caso](/assets/manual/cap20-pncp-prazo.svg)

#### Exemplo 1: uma pasta com sanção na assinatura acima das outras

*Os nomes e valores abaixo são fictícios, só para ilustrar.*

A Secretaria X tem 400 contratos avaliados em **Todo o período**, e 8 deles têm empresa sancionada na assinatura: 8 ÷ 400 = 2,0%. A Fundação Y tem 250 contratos e 2 casos: 2 ÷ 250 = 0,8%. Com a ordem padrão, a Secretaria X aparece acima da Fundação Y.

Isso significa que a Secretaria X tem **mais exposição** a fornecedores sancionados, e não que ela contratou mal. O próximo passo é abrir a página da pasta, ler a lista de contratos com empresa sancionada na assinatura e procurar nos processos se a sanção valia mesmo para aquele contrato (uma sanção de outro âmbito ou uma liminar pode explicar).

#### Exemplo 2: a pasta de poucos contratos que parece a pior

*Fictício.* O Hospital Z tem 10 contratos avaliados, e 3 deles com prazo curto: 3 ÷ 10 = 30%. A Secretaria X tem 400 contratos e 40 com prazo curto: 40 ÷ 400 = 10%. À primeira vista, o hospital parece três vezes mais exposto.

Não é uma boa leitura. Com 10 contratos, um caso a mais ou a menos muda a porcentagem em 10 pontos. Por isso o Hospital Z fica em **Amostra pequena**, sem percentil. Compare as pastas só dentro da lista principal e, para o hospital, abra os 10 contratos um a um.

#### Exemplo 3: a exposição subiu de um período para o outro

*Fictício.* Na página da Fundação Y, a tabela de evolução mostra 1,0% de contratos com sanção na assinatura em 2019–2022 (10 de 1.000) e 2,0% em 2023–2026 (20 de 1.000). A porcentagem dobrou.

A leitura certa é "a exposição a fornecedores sancionados cresceu nessa pasta". Não é "a fundação passou a contratar mal". Antes de concluir qualquer coisa, abra os 20 contratos do período recente e veja se há um padrão: a mesma empresa, o mesmo tipo de objeto, a mesma sanção.

#### Exemplo 4: o contrato que apareceu tarde no PNCP

*Fictício.* Um contrato de manutenção predial foi assinado em 3 de março e aparece no PNCP em 15 de abril, cerca de 30 dias úteis depois. Está fora do prazo tanto na contratação direta quanto na licitação. A ficha do contrato avisa, e a unidade soma mais um caso na coluna **Mais de 20**. A empresa não ganha nem perde pontos.

Agora a armadilha: uma unidade com muitos casos em **Mais de 20** pode estar apenas publicando em lote ou corrigindo registros antigos, e a data então reflete o ato do órgão, não o atraso original. Há também unidades municipais que aparecem sob o CNPJ do Estado no PNCP e não são órgãos do Estado. O próximo passo é abrir o registro pelo link da lista e comparar as datas com o processo.

#### Um roteiro em seis passos

1. Abra **Órgãos**, leia o aviso e escolha um período.
2. Deixe a ordem em **sanção na assinatura** e olhe as primeiras linhas da lista principal.
3. Ignore, por ora, a lista de **Amostra pequena**: ela não compara.
4. Clique no nome de uma pasta e olhe o radar, a tabela de percentis e os contratos com empresa sancionada na assinatura.
5. Abra os processos desses contratos e leia a justificativa. Só ali se descobre a explicação.
6. Para os prazos, abra **Publicação no PNCP (art. 94)**, escolha a unidade com mais casos em **Mais de 20** e confira, pelo link, se o registro tem data de lote ou erro.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

Os indicadores de órgão olham para quem contrata, e não para quem é contratado. Pedido do usuário em 26/11/2026: "um termômetro para sabermos qual pasta tem mais ou menos cuidado ao checar empresas com penalidade e restrições", sem comprometer o órgão. Por isso a linguagem é de **exposição**, e a tela traz um aviso fixo de que não avalia a gestão. **Nada aqui entra no score.**

### 20.1 Os cinco eixos de exposição

Cada eixo é a proporção dos contratos avaliados da pasta que têm o fator (`Empresas::EIXOS_ORGAO`). A página da pasta mostra os cinco no radar e na tabela de percentis; a lista de pastas mostra quatro (sem **Empresa de risco**) e acrescenta a coluna **% com indício**, que conta os contratos com risco alto ou médio no score por contrato (Capítulo 15), e não a empresa:

| Eixo | Conta os contratos com |
| --- | --- |
| Sanção na assinatura (eixo principal e ordenação padrão) | Empresa sancionada na data da assinatura |
| Empresa de risco | Empresa de risco alto ou médio |
| Direta ou emergencial | Contratação direta, emergencial ou emergencial irregular |
| Prazo curto | Prazo de propostas abaixo do mínimo legal |
| Concentração | Parcela dos contratos com os 5 maiores fornecedores |

**Comparação justa.** O percentil de cada pasta (0 = menor exposição, 100 = maior) só é calculado entre pastas com 30 ou mais contratos avaliados no mesmo período; as menores ficam à parte, marcadas como amostra pequena. A tela mostra um gráfico de radar com a mediana das pastas tracejada, e uma tabela equivalente.

**Períodos.** Blocos fixos de quatro anos a partir de 2007. O motivo da divisão em blocos não está escrito no repositório, por pedido expresso; o manual registra apenas que a escolha é do projeto.

**Quem conta como pasta.** Só o que começa como órgão do Estado (secretaria, gabinete, procuradoria, controladoria, defensoria, governadoria, fundação, instituto) ou é vinculada conhecida. Cabeçalhos cortados e rótulos genéricos do Diário ("Várias vinculadas", "Avisos, editais e termos de contratos") ficam fora; 14 contratos ficaram fora da aba por isso, com nota na página.

> **Exemplo (medido em produção, 26/11/2026).** Uma pasta tinha 1,6% de contratos com empresa sancionada na data da assinatura (21 de 1.295): 0,8% em 2019–2022 e 2,1% em 2023–2026. A leitura correta é "a exposição a fornecedores sancionados cresceu nessa pasta", e não "a pasta contratou mal". Pode haver justificativa nos autos, como uma sanção de outro âmbito ou uma liminar.

### 20.2 Publicação do contrato no PNCP (art. 94)

No ar desde 27/11/2026 (commit `5e440f9`, migração 052): uma aba "PNCP" no painel, por unidade, e um aviso na ficha de cada contrato. É a tipologia T22 do catálogo de indícios.

**O que mede.** Quantos dias úteis se passaram entre a assinatura do contrato e a sua divulgação no PNCP.

**Base.** Lei 14.133, art. 94: a divulgação no PNCP é condição indispensável para a eficácia do contrato e dos aditivos, em até 10 dias úteis da assinatura na contratação direta e 20 na licitação. Antes da divulgação, o contrato não produz efeito. Nos contratos de urgência a eficácia começa na assinatura, mas os prazos são os mesmos, sob pena de nulidade (§ 1º). Grau de evidência: lei; validação: nenhuma.

**Por que é do órgão e fica fora do score.** A obrigação de publicar é do órgão, não da empresa (`app/PncpPublicacao.php`). Nada daqui muda a pontuação de empresas ou contratos.

**Como é coletado.** `tools/doerj_pncp_contratos.py` consulta a API pública de contratos do PNCP pelo CNPJ do Estado, sem login. O filtro da API é a data de publicação, por isso o cron diário relê os dois últimos meses, para pegar os publicados com atraso; a carga inicial, desde janeiro de 2024, roda uma vez no servidor. Vale a regra "200 não é sucesso": só se aceita a resposta completa, com todos os registros que ela promete, e um mês que falha não grava nem apaga nada. Fornecedor pessoa física não tem CPF nem nome gravados.

| Situação | Dias úteis entre assinatura e publicação |
| --- | --- |
| No prazo | Até 10 |
| Fora do prazo só se for contratação direta | 11 a 20 |
| Fora do prazo em qualquer caso | Mais de 20 |
| Dado inconsistente | Publicado antes da assinatura |

**Na ficha do contrato.** O painel procura no PNCP o termo inicial do mesmo processo. Fora do prazo, mostra "Publicado no PNCP N dias úteis depois da assinatura (art. 94 da Lei 14.133: contrato ineficaz até a publicação)", com o link para o registro; no prazo, mostra só a data de publicação.

> **Exemplo.** Um contrato fictício de manutenção predial é assinado em 3 de março e aparece no PNCP em 15 de abril: cerca de 30 dias úteis depois. Está fora do prazo seja a contratação direta ou por licitação. A ficha do contrato avisa, e a unidade que o assinou soma mais um caso na coluna "mais de 20". A empresa não perde nem ganha pontos.

**Números da carga completa** (concluída em 27/11/2026 e registrada no `STEPS.md`): meses de publicação de janeiro de 2024 a novembro de 2026, 16.885 registros no PNCP, dos quais 8.849 termos iniciais de contrato assinados desde 2024, em 156 unidades. Atraso mediano de 3 dias úteis; 74,5% publicados em até 10 dias; 12,8% de 11 a 20 (fora do prazo só se for contratação direta); 12,7% com mais de 20 (fora do prazo em qualquer caso); 59 publicados antes da assinatura (dado inconsistente). Esses números substituem a amostra de 6 meses que o catálogo registrou antes (T22). O catálogo registra também que cerca de 16 relatórios da ação coordenada da CGE-RJ de 2026 apontaram publicação fora do prazo.

| Unidade | Termos iniciais com mais de 20 dias úteis | Termos iniciais da unidade |
| --- | --- | --- |
| Fundo Especial da PM | 190 | 648 |
| Secretaria de PM | 74 | 391 |
| Administração Central | 73 | 578 |
| Fundo do Corpo de Bombeiros | 52 | 183 |
| Fundo Estadual de Saúde | 43 | 125 |

**Achado de dado.** Unidades municipais aparecem sob o CNPJ do Estado no PNCP, como a Fundação de Arte de Niterói, a Prefeitura de Paraíba do Sul e o Fundo Municipal de Saúde de Macaé. Não são órgãos do Estado e não devem ser lidas como tal; a página do painel ainda precisa dizer isso (pendência registrada no `STEPS.md`).

**Falsos positivos conhecidos (catálogo, T22):**

- publicação em lote ou retificação do registro: a data pode refletir o ato do órgão, e não o atraso original;
- dado inconsistente na origem: publicação anterior à assinatura em cerca de 0,6% dos contratos;
- contratação direta, de prazo 10, que o painel ainda não distingue da licitação.

**Limites:**

- Por não separar contratação direta de licitação, o painel destaca só os casos com mais de 20 dias úteis, fora do prazo em qualquer hipótese.
- Universo: só o CNPJ do Estado (administração direta e fundos). Autarquias e fundações com CNPJ próprio ficam de fora.
- Dias úteis sem sábado, domingo e feriado nacional; feriado estadual e ponto facultativo não entram.
- Só termos iniciais de contrato, assinados a partir de 01/01/2024.

# Parte V. Dados pessoais e limites

## 21. Dado pessoal: o que é público, o que é restrito e por quê

### Em palavras simples: dado pessoal em uma página

Todo mundo sabe em que rua o vizinho mora. Outra coisa é alguém anotar todo dia a que horas ele sai e volta e guardar tudo numa pasta com busca. Cada informação, isolada, é inofensiva. Reunidas, formam um retrato. O painel lida com isso todos os dias: os dados que ele usa já são públicos, mas juntá-los muda o risco. Por isso, para cada dado sobre uma pessoa, o projeto faz uma pergunta: **isto é necessário para fiscalizar contratações?** Se não for, o dado não entra, ou entra escondido.

#### Por que isso importa

O nome de um sócio pode ajudar a descobrir que uma empresa tem ligação com quem decide a compra. O mesmo nome pode ser de outra pessoa, de um homônimo. Um vazamento de CPF faz estrago real em quem nada tem a ver com contratos. Por isso o painel mostra o necessário a quem tem função de fiscalizar, mostra menos ao público e **não guarda o que não precisa guardar**.

**O que este capítulo não é.** Não é uma garantia de segurança absoluta: o próprio projeto registra os limites que ficam e os dois incidentes que já ocorreram. Também não diz que um dado exibido no painel pode ser usado para qualquer fim: a publicidade legal do dado não autoriza reuso ilimitado.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Dado pessoal | Informação sobre uma pessoa identificada ou identificável. Nome de sócio e CPF são dados pessoais. CNPJ, razão social e endereço de empresa não são |
| LGPD | A Lei Geral de Proteção de Dados (Lei 13.709/2018), que protege a pessoa física |
| Necessidade | Só se trata o mínimo necessário para a finalidade |
| CPF mascarado | O número com parte dos dígitos escondida, de modo que não dá para reconstruí-lo |
| Ficha pública | A página aberta da empresa. Não lê do banco os campos pessoais |
| Painel | A área que exige o link pessoal enviado pelo projeto. Mostra os dados de pessoa necessários à fiscalização |
| Área interna | A área que exige a senha do servidor |
| vínculo detectado / mudança no quadro detectada / doação detectada (ano) | Os únicos avisos sobre pessoas que a ficha pública mostra, sem nome, sem valor e sem candidato |
| nome igual | Aviso do painel de que o nome de um sócio é igual ao de um servidor. Não afirma que é a mesma pessoa |
| Pessoa A, Pessoa B | Os pseudônimos que trocam nomes reais no pacote de consulta para IA |
| MEI | Microempreendedor individual: a razão social leva o nome da pessoa |
| Sem indexação | Pedido aos buscadores para não listarem a página. É pedido, não cadeado |

#### Onde isso aparece no painel

Pense em três camadas, cada uma com uma porta:

1. **Ficha pública.** Aberta. Mostra os dados da empresa (CNPJ, razão social, endereço, situação, contratos e sanções) e apenas avisos sobre pessoas.
2. **Painel.** Exige link pessoal. Mostra também o score, os indícios, o nome de sócio com CPF mascarado, as doações com doador, valor e candidato, e o aviso **nome igual**.
3. **Área interna.** Exige a senha do servidor e traz os mesmos dados do painel.

Abaixo das três camadas há uma regra que vale para todas: o **CPF completo nunca é gravado**. Documento de identidade, ID funcional e endereço de pessoa em auto de infração são mascarados na coleta.

![Três camadas de acesso: a ficha pública só mostra avisos sobre pessoas, o painel e a área interna mostram mais, e o CPF completo não é gravado em nenhuma](/assets/manual/cap21-camadas.svg)

#### Exemplo 1: o que cada camada mostra de um sócio

*Os nomes abaixo são fictícios, só para ilustrar.*

O Sócio A aparece no quadro societário da Empresa Alfa. Na ficha pública, a pessoa que consulta vê apenas "vínculo detectado". No painel, quem tem o link vê o nome do Sócio A e o CPF mascarado. Em nenhuma camada existe o CPF completo.

O próximo passo, para quem faz fiscalização, é usar o painel. Quem só tem acesso à ficha pública não precisa do nome para saber que há um vínculo a verificar.

#### Exemplo 2: o nome igual que não prova nada

*Fictício.* O painel mostra "nome igual" entre o Sócio B da Empresa Beta e um servidor da Secretaria X. O painel não tem o CPF completo do servidor nem a lotação dele, porque a folha do Estado não é pública com CPF. Os dois só foram comparados pelo nome.

Isso não confirma que são a mesma pessoa. Muita gente tem o mesmo nome. Trate como pista e confira por outros meios, fora do painel, antes de levar a qualquer conclusão.

#### Exemplo 3: por que o nome do servidor nomeado fica no acervo

*Fictício.* Quando o Diário publica a nomeação de uma pessoa, o nome fica no acervo, porque nomeação é ato público e esconder o nome esvaziaria a transparência. O que sai é o documento (CPF, identidade, ID funcional), que não acrescenta nada à fiscalização.

#### Exemplo 4: o MEI que aparece com o nome da pessoa

*Fictício.* Uma empresa individual tem como razão social o nome completo de uma pessoa. Na ficha pública, o nome aparece como nome de empresa. Isso é um limite que o projeto reconhece: a razão social é dado da empresa, mesmo quando coincide com o nome da pessoa.

#### Um roteiro em quatro passos

1. Envie o link do painel só a quem tem função de fiscalização.
2. Ao ver sócio, doador ou "nome igual", lembre que é dado pessoal e que serve à fiscalização, não à curiosidade.
3. Não conclua nada por "nome igual": confirme em outra fonte.
4. Ao pedir ajuda a uma IA, use o pacote de consulta, que troca nomes por "Pessoa A", "Pessoa B".

As seções a seguir explicam em detalhe as regras da LGPD aplicadas ao projeto, as medidas de proteção, os incidentes registrados e os limites que ficam.

O painel trabalha com dados que o próprio Estado e a União publicam. Ainda assim, reunir esses dados muda o risco: um PDF por dia, que exige saber a data, é uma coisa; um acervo com busca, que monta em segundos o histórico de uma pessoa, é outra (`REQUIREMENTS.md`, RF-COL-30). O projeto trata cada dado pessoal pela pergunta "isto é necessário para fiscalizar contratações?".

### 21.1 LGPD em três ideias

- **Dado pessoal** é informação sobre pessoa natural identificada ou identificável (Lei 13.709/2018, art. 5º, I). Nome de sócio e CPF, mesmo mascarado, são dados pessoais. CNPJ, razão social e endereço de empresa não são: a lei protege a pessoa natural.
- **Dado público também tem regra.** O tratamento de dado de acesso público deve considerar a finalidade, a boa-fé e o interesse público que justificaram a sua publicação (art. 7º, § 3º). Nas palavras do projeto: publicidade legal não autoriza reuso ilimitado.
- **Necessidade.** Só se trata o mínimo necessário para a finalidade (art. 6º, III). O que não se guarda não vaza.

### 21.2 Onde fica cada dado

| Dado | Ficha pública | Painel e área interna | Guardado? |
| --- | --- | --- | --- |
| CNPJ, razão social, endereço e situação da empresa | Sim | Sim | Sim |
| Contratos, sanções de pessoa jurídica | Sim | Sim | Sim |
| Score e indícios | Não | Sim | Sim |
| Nome de sócio, qualificação, CPF mascarado | Não (só "vínculo detectado" e "mudança no quadro detectada") | Sim | Sim |
| Coincidência de nome entre sócio e servidor | Não | Sim, como "nome igual" | Sim |
| Doador, valor e candidato | Não (só "doação detectada (ano)") | Sim | Sim |
| CPF completo (Diário, CGU, TSE) | Não | Não | **Nunca** |
| Documento de identidade, ID funcional, endereço de pessoa em auto de infração | Não | Não | Mascarados na coleta |

O nome do servidor nomeado ou exonerado fica no acervo: nomeação é ato público, e esconder o nome esvaziaria a transparência. Sai o documento, que não acrescenta nada à fiscalização.

### 21.3 As medidas

1. **Máscara antes de gravar.** CPF, identidade e ID funcional são mascarados na extração do Diário: o banco nunca vê o número, nem o backup, nem uma cópia do banco.
2. **CPF completo só em memória.** O da CGU é descartado na carga; o do TSE só existe na ferramenta local enquanto ela casa doadores com sócios. Os carregadores recusam qualquer sequência de 11 dígitos.
3. **Dado pessoal nunca em arquivo no servidor.** Sócios, detalhes de vínculo, linha do tempo e doações vão ao banco pela entrada padrão do ssh; as ferramentas do servidor recusam arquivo.
4. **Restrição por camada.** A ficha pública não lê do banco os campos pessoais; o painel exige link pessoal; a área interna exige a senha do servidor.
5. **Sem indexação.** As páginas pedem aos buscadores que não as indexem. O projeto registra que isso é pedido, não cadeado: buscador que respeita a convenção obedece; raspador determinado, não (RF-COL-31).
6. **Pseudônimos para IA.** O pacote de consulta troca nomes de pessoas por "Pessoa A", "Pessoa B" (Capítulo 16).
7. **Repositório público, sem dado pessoal.** O código está no GitHub, aberto. Por isso nenhum CPF, caso com nome ou lista de processos reais entra no repositório. Um CPF válido e dois nomes, provavelmente de pessoas reais, que estavam num teste antigo, foram trocados por dados fictícios e apagados de todo o histórico em 02/10/2026 (DP-03). O histórico foi limpo de novo em dezembro de 2026, antes e depois da abertura.

### 21.4 Incidentes registrados

O projeto registra os próprios erros, e o perito deve saber deles:

- **25/11/2026:** na publicação dos sócios, um pacote com o arquivo de sócios ficou alguns minutos numa pasta pessoal do servidor, fora da área web, por um envio na ordem errada. Foi apagado, e a regra "dado pessoal nunca em arquivo no servidor" nasceu desse incidente.
- **25/11/2026:** 1 sanção da CGU, em 9.037, tinha o CPF completo dentro do número do processo e foi gravada na primeira carga. O campo passou a ser descartado e a tabela foi recarregada, com zero restantes.

### 21.5 Limites que ficam

- **MEI e empresário individual** têm o nome da pessoa na razão social, que aparece como nome de empresa, inclusive na ficha pública.
- **O código do link** passa pela URL de entrada e pode ficar no log do servidor web, visível só à conta da hospedagem (Capítulo 2).
- **O convidado do painel vê dado pessoal.** A restrição depende de o link ir só a quem tem função de fiscalização; a decisão de 25/11/2026 limita os links a servidores públicos de confiança.

## 22. Limites do painel e o que ele não faz

### Em palavras simples: os limites do painel em uma página

Um detector de fumaça apita quando sente fumaça. Não sabe se é um incêndio ou uma torrada queimada, e não sabe se o fogo está em outro cômodo. O painel é assim: ele aponta onde pode haver algo a verificar, e não decide o que aconteceu. A pergunta deste capítulo é: **posso usar o painel como prova, e o que ele não consegue ver?**

#### Por que isso importa

Se alguém apresentar o painel como mais do que ele é, duas coisas ruins podem acontecer. A primeira é acusar uma empresa ou um servidor com base em coincidências. A segunda é achar que, onde o painel nada mostra, está tudo certo. Nenhuma das duas leituras é correta. O painel lê dados públicos, que têm erro, e não vê os documentos do processo.

**O que o painel não é.** Não é prova, não é julgamento e não substitui a edição oficial do Diário. O score é uma ordem de fila: diz por onde começar, não quem errou. O painel também não chama inteligência artificial para decidir nada.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Indício | Um sinal que justifica olhar melhor. Não prova nada sozinho |
| Prova | O que se estabelece num processo, administrativo ou judicial, com defesa |
| Autos | O processo em si: justificativas, pareceres, pesquisa de preços, defesa |
| Contraditório | O direito de se defender antes de uma decisão |
| Origem | O órgão que publicou o dado (Diário, SIGA, PNCP, Receita, CGU, TSE) |
| Licitante perdedor | Empresa que concorreu e não venceu. As bases públicas só trazem a vencedora |
| Pesos não calibrados | Os pontos do score ainda não foram testados contra casos já apurados |

#### Onde isso aparece no painel

Não há uma tela só para os limites. Eles estão em avisos em várias telas (o aviso fixo da tela **Órgãos**, a ressalva de "indício para verificação" nos prazos do PNCP) e neste capítulo, que reúne tudo num lugar. Em especial, a tabela 22.2 lista o que o painel **não enxerga**: licitantes perdedores, preço por item, execução e subcontratação, parentesco, CPF e lotação do servidor, ramo da empresa contra o objeto, soma dos aditivos, local de execução, autarquias com CNPJ próprio no PNCP e contratos anteriores a 2019 no Diário.

![O painel faz só a primeira de quatro etapas: aponta onde olhar. Ler os autos, ouvir a defesa e decidir cabem ao processo](/assets/manual/cap22-indicio-prova.svg)

#### Exemplo 1: datas próximas não provam relação

*Os nomes abaixo são fictícios, só para ilustrar.*

O Sócio A entra no quadro da Empresa Alfa em 10 de janeiro, e a Secretaria X assina um contrato com a Alfa em 20 de janeiro. As datas são próximas, e o painel mostra a coincidência. Mas coincidência não é causa: a empresa pode ter sido contratada por uma licitação aberta meses antes, e o sócio pode ter entrado por motivo sem ligação nenhuma.

O próximo passo é abrir o processo do contrato e ver como a Alfa foi escolhida, antes de qualquer conclusão.

#### Exemplo 2: o painel não mostra nada, e isso não quer dizer que está tudo certo

*Fictício.* A Empresa Beta venceu um pregão da Fundação Y e não tem nenhum indício no painel. O painel só vê a vencedora: não sabe se houve uma única proposta, se concorrentes eram ligados entre si ou se os preços por item estavam acima dos de outros órgãos. Ele também não vê a execução do contrato.

Ausência de indício não é atestado de regularidade. Significa que, **com os dados que o painel enxerga**, nada se destacou. Se houver outra razão para olhar, o caminho continua sendo o processo.

#### Exemplo 3: dado errado na origem parece indício

*Fictício.* Um órgão publica o contrato da Empresa Gama com o CNPJ de outra empresa, ou com uma data errada. O painel lê o texto do PDF como veio e pode mostrar um vínculo ou um atraso que não existe. Por isso cada fator mostra a fonte, e a prova é sempre a edição oficial.

O próximo passo é abrir a publicação original no Diário e comparar com o que o painel mostrou.

#### Um roteiro em cinco passos

1. Leia o indício como uma pergunta, não como uma resposta.
2. Veja a fonte indicada no próprio fator e confira o dado na origem.
3. Abra os autos: justificativa, parecer, pesquisa de preços.
4. Releia a lista do que o painel não enxerga e pergunte se o seu caso cai numa dessas lacunas.
5. Registre o que foi conferido. Só um processo, com defesa, pode chegar a uma prova.

As seções a seguir explicam em detalhe por que indício não é prova, o que o painel não enxerga, o que depende de alguém e as perguntas que um perito pode fazer.

O painel prioriza; não julga. Este capítulo reúne, num só lugar, o que ele não enxerga e o que ele não pode afirmar, para que ninguém o apresente como mais do que é.

### 22.1 Por que indício não é prova

1. **Os dados têm erro na origem.** Órgãos publicam CNPJ de outra empresa, datas erradas e nomes cortados; o painel lê texto de PDF.
2. **O painel não vê os autos.** A justificativa de uma emergência, o parecer jurídico, a pesquisa de preços e a defesa da empresa estão no processo, não nas bases públicas.
3. **Coincidência não é causa.** Um sócio que entra antes de um contrato, uma doação antes de uma contratação: datas próximas não provam relação.
4. **Nome igual não é a mesma pessoa.** Sem CPF completo, sócio e servidor são comparados pelo nome.
5. **Os pesos não foram calibrados** com casos apurados (aberto A5).
6. **Não há contraditório.** Prova, no processo administrativo ou judicial, exige defesa; o painel só aponta onde começar a perguntar.

### 22.2 O que o painel não enxerga

| Lacuna | Por quê | O que deixa de fora |
| --- | --- | --- |
| Licitantes perdedores | Diário, SIGA e PNCP só publicam a vencedora | Proposta única, cartel, rodízio, concorrentes ligados no mesmo certame |
| Preço por item | Os resultados do PNCP por item ainda não são coletados | Preço acima do de outros órgãos, desconto nulo ou excessivo |
| Execução e subcontratação | Prestação de contas das organizações sociais não é coletada | Desvio por intermediárias, notas acima do executado |
| Parentesco | Não há base pública | Empresa de parente de servidor |
| CPF e lotação do servidor | Folha do Estado não é pública com CPF | Confirmação de que o sócio é o servidor |
| Ramo (CNAE) contra o objeto | Dado existe na Receita, ainda não usado | Ramo incompatível com o objeto. Capital social e porte já aparecem na ficha do painel como contexto, fora do score (27/11/2026) |
| Acréscimo acumulado dos aditivos | Não somado | Aditivos acima de 25% do valor inicial |
| Local de execução | O objeto raramente cita o município | O mapa localiza 26 dos 903 contratos com indício (97% sem local) |
| Autarquias com CNPJ próprio no PNCP | Só o CNPJ do Estado é coletado | Prazos e publicações dessas entidades |
| Contratos antes de 2019 no Diário | Extração de empresas feita de 2019 a 2026 | Só aparecem pelo SIGA, desde 2011 |

### 22.3 O que depende de alguém

- Atualizações manuais: CNPJ de nomes novos, cadastro e vínculos da Receita, TSE (Capítulo 6).
- A tarefa semanal de sócios depende do computador local ligado.
- Decisões pendentes do usuário que mudariam o score: tirar da soma a qualidade de dado (`cnpj_divergente`) e a herança `empresa_alto`/`empresa_medio`; o destino de `sucessao`, `ex_servidor` e `rescindido`; o peso de `prazo_curto`; (a materialidade fora da soma e a convergência para o nível alto foram decididas em 08/12/2026, Capítulo 13); investigar a fonte de participantes dos pregões (`docs/indicios/README.md`).

### 22.4 Perguntas que um perito pode fazer

| Pergunta | Onde está a resposta |
| --- | --- |
| De onde vem este número? | Cada fator traz a fonte e o detalhe; o cálculo registra a edição da Receita, a extração do SIGA e a última edição do Diário usadas (Capítulo 6) |
| Quem escolheu este peso, e com base em quê? | O projeto; a ficha mostra o fundamento da tipologia, e o manual marca o que é escolha (Capítulos 13 a 15) |
| O sistema já errou? | Sim, 24 erros de regra corrigidos e registrados, com teste que impede a volta (Capítulo 16) |
| Como sei que o dado pessoal está protegido? | Camadas de acesso, máscara na coleta, CPF completo nunca gravado, incidentes registrados (Capítulo 21) |
| O texto do Diário no painel vale como prova? | Não; a prova é a edição oficial (Capítulos 2 e 7) |
| O score acerta? | Não foi validado contra casos apurados; o teste contra os casos da CGE-RJ deu ganho pequeno (Capítulo 13) |
| Uma IA decide alguma coisa? | Não. O painel não chama IA; o analista pode consultar uma, com pseudônimos, e decide (Capítulo 16) |

# Parte VI. Consulta ao acervo

## 23. Tomada de contas no Diário

### Em palavras simples: o que é a tela de Tomada de contas

Pense no Diário Oficial como um grande mural de avisos, com recortes guardados desde 2008. Ninguém consegue ler o mural inteiro. A tela de Tomada de contas é uma lupa: ela separa todos os recortes que falam em "tomada de contas" e mostra cada um com a data, o órgão e o trecho em que o termo aparece. Pergunta que a tela responde: **o que o Diário já publicou sobre tomada de contas, neste órgão, neste ano?**

Tomada de contas é um procedimento do próprio governo. Quando um órgão recebe dinheiro público e a prestação de contas não chega, ou é reprovada e não se acerta, o Estado abre uma conferência: levanta os fatos, identifica quem responde, calcula o prejuízo e tenta recuperar o dinheiro. A versão **especial** é a que se abre justamente nesses dois casos.

#### Por que isso importa

Uma tomada de contas aberta pode ser sinal de que algo deu errado com um dinheiro público: um repasse sem comprovação, uma obra sem relatório. Também pode ser o contrário: um procedimento de rotina, aberto por prudência e encerrado sem dano nenhum. A existência da matéria no Diário mostra que o Estado olhou para o caso. A tela não diz qual das duas situações é a verdadeira. Mostra onde começar a procurar.

#### O que a tela não é

Ela não acusa ninguém e **não é um fator do score**: nada aqui muda a pontuação de empresas ou de contratos. Os dados vêm só do texto do Diário Oficial, que a Imprensa Oficial publica em PDF como "sem valor legal". A prova é a edição oficial, que se abre pelo link de cada item. A tela também não diz se o procedimento terminou, nem se alguém foi condenado: ela só mostra o que foi publicado.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Matéria | Cada publicação do Diário que contém o termo "tomada de contas" (ou "tomadas de contas"). O número entre parênteses no título é o total de matérias que passam pelos filtros |
| Ano / Órgão / Tipo | Os três filtros. **Tipo** é a categoria da matéria; **Todos** e **Qualquer** significam "sem filtro" |
| Classificação automática | Um rótulo que o sistema põe por regras de texto, para ajudar a navegar. Não é a natureza jurídica do ato e pode errar |
| Tomada de contas especial | Categoria das matérias que usam essa frase: o tipo de procedimento aberto quando a prestação de contas é omitida ou reprovada sem regularização |
| Instauração | Categoria dos atos que abrem uma tomada de contas |
| Comissão | Categoria dos atos que formam, constituem ou trocam a comissão de tomada de contas |
| Revogação ou alteração | Categoria dos atos que cancelam ou mudam uma portaria ou resolução sobre tomada de contas |
| Aviso ou notificação | Categoria dos avisos em que a comissão notifica, intima ou convoca um responsável |
| Menção de competência (contexto) | O termo aparece numa norma de outro assunto, só para dizer quem tem a atribuição. Não é uma tomada de contas |
| Processo | O número do processo SEI (o sistema de processos do Estado) que o ato escreveu. Vem com o link **cruzar com órgãos, empresas e contratos** |
| Empresa vinculada | Empresa do painel ligada ao mesmo número de processo. O casamento é pelos dígitos do processo, sem consultar o SEI |

#### Como a tela está organizada

1. **Título e aviso, no alto.** O título traz o total de matérias, como **Tomada de contas (176)**. Logo abaixo, o aviso lembra que a classificação é automática e que a prova é a edição oficial.
2. **Filtros.** Escolha o **Ano**, o **Órgão** e o **Tipo** e clique em **Aplicar**. **Limpar** volta à lista inteira. Os filtros em uso aparecem como etiquetas que se removem com um clique.
3. **Categoria e título da matéria.** A etiqueta colorida, como **Instauração**, é a categoria automática. O título é um link que abre a publicação.
4. **Órgão, data, página e link.** Mostra quem publicou, quando e em que página. **Abrir a publicação no Diário** leva ao ato.
5. **Vínculo com o processo.** Quando o ato escreveu um número de processo, aparece o link **cruzar com órgãos, empresas e contratos** e, se houver, as empresas vinculadas (até três nomes, com "e mais" para o resto).
6. **Trecho da menção.** O pedaço do texto em volta do termo. Leia-o sempre: é ele que mostra se o ato é, de fato, uma tomada de contas ou só cita o assunto. Embaixo da lista fica a paginação, com 30 matérias por página.

![A tela de Tomada de contas tem filtros no alto e, em cada matéria, a categoria, o órgão e a data, o vínculo com o processo e o trecho do texto](/assets/manual/cap23-tela.svg)

#### Exemplo 1: um ato que abre uma tomada de contas

*Os nomes abaixo são fictícios, só para ilustrar.* A lista mostra uma matéria da Secretaria X com a categoria **Instauração**. O trecho diz que fica instaurada tomada de contas para apurar fatos descritos num processo. Ao lado aparece o processo SEI e uma empresa vinculada, a Empresa Alfa. A leitura honesta é: o Diário registra que a Secretaria X abriu uma conferência ligada a esse processo, e a Empresa Alfa aparece ligada ao mesmo número de processo. Isso não diz que a empresa errou. **Próximo passo:** clique em **Abrir a publicação no Diário**, leia o ato inteiro e depois clique em **cruzar com órgãos, empresas e contratos** para ver os outros contratos do processo.

#### Exemplo 2: a armadilha, uma matéria que só cita o assunto

*Fictício.* Você filtra o ano de 2026 e vê 10 matérias da Fundação Y. Parece muita coisa. Mas 8 têm a categoria **Menção de competência (contexto)**: são regimentos e normas de outro assunto que dizem apenas que cabe a algum setor "instaurar tomada de contas, quando for o caso". Nenhuma abre procedimento contra ninguém. Só 2 das 10 são atos de verdade (uma **Instauração** e uma **Comissão**). Contar o número do título como se fossem 10 tomadas de contas seria um erro: o total conta matérias com o termo, não procedimentos. **Próximo passo:** use o filtro **Tipo** para tirar o contexto da lista e leia o trecho de cada matéria que sobrar.

#### Exemplo 3: o rótulo pode errar

*Fictício.* Uma matéria aparece como **Aviso ou notificação**, mas o trecho mostra que se trata de um edital com várias providências, uma delas sobre tomada de contas. A regra automática viu uma palavra como "notifica" e escolheu a categoria. O rótulo erra para os dois lados: pode chamar de aviso o que é outra coisa, e pode deixar de reconhecer um ato que merecia a categoria. **Próximo passo:** confie no trecho e no ato publicado, não na etiqueta.

#### Um roteiro em 5 passos

1. Abra **Tomada de contas** e escolha o **Ano** e, se já souber, o **Órgão**. Clique em **Aplicar**.
2. Passe os olhos pelas categorias. Deixe para o fim as de **Menção de competência (contexto)**.
3. Em cada matéria que interessa, leia o **trecho da menção** antes de qualquer coisa.
4. Clique em **Abrir a publicação no Diário** e leia o ato inteiro na edição oficial.
5. Se o ato traz um processo, clique em **cruzar com órgãos, empresas e contratos** para ver quais empresas e contratos estão ligados a ele.

As seções a seguir explicam em detalhe as regras de classificação, a medição e o cruzamento com o grafo da empresa, para quem precisa conferir os números.

A página **Tomada de contas** (`/painel/tomada-de-contas`) localiza, no acervo inteiro do Diário Oficial (desde 2008), o que menciona tomada de contas. É uma consulta ao texto do Diário, não um fator do score: nada aqui muda a pontuação de empresas ou contratos.

**O que é tomada de contas.** Procedimento administrativo que apura responsabilidade quando a prestação de contas é omitida ou reprovada sem regularização, ou quando há irregularidade que cause (ou possa causar) dano ao erário: levanta os fatos, identifica os responsáveis, quantifica o prejuízo e busca o ressarcimento aos cofres públicos. No Estado do Rio, os próprios atos do Diário citam a Deliberação TCE-RJ nº 279/2017 e a Resolução CGE nº 107/2021 como regras do procedimento; este manual as registra como citadas pelos atos, sem tê-las lido integralmente. A **tomada de contas especial** é instaurada quando a prestação de contas é omitida ou reprovada sem regularização.

**O que a página busca.** As duas formas do termo — "tomada de contas" e "tomadas de contas" — pelo índice de texto completo do acervo (`TomadasContas::BUSCA`). Cada matéria aparece com data, órgão, o título do ato, um trecho ao redor da menção e o link para a publicação no Diário.

**Classificação automática.** Cada matéria recebe uma categoria por regras de texto (`TomadasContas::classificar`), marcada como automática na tela. Ela serve para navegar, não para dizer a natureza jurídica do ato:

| Categoria | O que a regra reconhece |
| --- | --- |
| Tomada de contas especial | a frase "tomada de contas especial" |
| Instauração | "instaura tomada de contas", inclusive o TITC da auditoria geral da UERJ |
| Comissão | formação, constituição ou redesignação da comissão de tomada de contas |
| Revogação ou alteração | "revoga/altera a resolução/portaria" que trata de tomada de contas |
| Aviso ou notificação | avisos em que a comissão notifica, intima ou convoca um responsável |
| Menção de competência (contexto) | o termo aparece em norma de outro assunto (descentralização de crédito, regimento interno, suprimento de fundos, edital de eliminação de documentos) |

**Medição.** Em 30/11/2026, o acervo de 2026 (54.678 matérias) tinha **176 matérias** com "tomada de contas", das quais **18** com "tomada de contas especial". O total histórico depende da série coletada desde 2008.

**No grafo da empresa.** Quando uma matéria de tomada de contas cita o CNPJ de uma empresa do painel (pela raiz de 8 dígitos), a ficha da empresa ganha um nó "tomada de contas" no grafo de relações, com link para a publicação, e a lista em texto ao lado. O casamento é só por CNPJ (`TomadasContas::daEmpresa`); a menção só pelo nome não gera nó, para não inventar vínculo com homônimo. Na medição de 2026, 33 das 176 matérias traziam CNPJ no texto.

**Cruzamento pelo SEI.** Cada matéria traz o número do processo SEI que o ato escreveu, ligado à busca por processo do painel (`/painel/empresas?processo=…`), que cruza o processo com órgãos, empresas e contratos do Diário e do SIGA. A própria página mostra, junto do SEI, as empresas vinculadas ao processo (`TomadasContas::empresasPorProcessos`), casadas pelos dígitos — a mesma regra de `Empresas::porProcesso`, sem consultar o SEI.

**Limites.** A classificação é heurística e erra para os dois lados — por isso o trecho fica ao lado de cada item. A presença do termo no texto não diz que o ato é, ele próprio, uma tomada de contas: pode ser só a menção de competência, e é para isso que existe a categoria "contexto". Como em todo o painel, o texto vem do PDF que a Imprensa Oficial publica como "sem valor legal"; a prova é a edição oficial (Capítulo 7).

## 24. Fornecedores sancionados

### Em palavras simples: o que é a tela de Fornecedores sancionados

Imagine a porta de uma festa com uma lista de pessoas barradas, feita por outra casa. Quem faz a lista é o governo federal: é o cadastro de empresas punidas. O Estado do Rio mantém a sua própria lista de convidados, que são as empresas com contrato no Portal de Compras. A tela de Fornecedores sancionados confere os nomes das duas listas e mostra quem aparece nas duas. Pergunta que a tela responde: **quem contrata com o Estado está impedido de contratar?**

#### Por que isso importa

Contratar com uma empresa punida pode ser sinal de que a checagem falhou. Mas há explicações inocentes. O contrato pode ser anterior à punição, e nesse caso a ordem das datas está certa. A sanção pode ser de outro ente, como um município, que em regra não vale para o Estado. A data que o sistema de compras mostra pode ser a de um termo aditivo, e não a da assinatura original. A tela não diz qual das situações é a verdadeira. Mostra onde começar a procurar.

#### O que a tela não é

Ela não conclui que algo é ilegal e não muda o score de nenhuma empresa. Os dados vêm de duas bases públicas: o cadastro federal de empresas punidas (CEIS e CNEP, este das sanções da Lei 12.846) e os contratos do SIGA, o sistema de compras do Estado. O que a tela prova é o encontro entre as duas bases. Se a sanção de fato impede aquele contrato é uma questão jurídica, que depende do processo.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| CEIS / CNEP | Os dois cadastros federais de sanções. A tela só usa as sanções **vigentes**, ou seja, ainda em vigor |
| Sanção vigente | O tipo da sanção (como impedimento ou suspensão), o cadastro, o órgão que puniu e o período, no formato "01/03/2026 a 01/03/2028" |
| Alcança o Estado? | **Sim** quando a sanção vale para o Estado do Rio. **Não, de outro ente** quando foi dada por outro órgão e, em regra, não vale aqui. Inidoneidade vale para toda a Administração; impedimento e suspensão valem, em regra, só para quem puniu |
| Contrato antes ou durante a sanção? | Quantos contratos foram assinados **durante a sanção** (do dia do início em diante) e quantos **antes** dela; ou **Não se aplica: a sanção não alcança o Estado**, quando a data nem é comparada |
| Contratos | Quantos contratos distintos a empresa tem no SIGA |
| Valor contratado | A soma do valor desses contratos. É o que foi contratado, não o que foi pago |

#### Como a tela está organizada

1. **Abertura.** O título e um texto curto que explica o cruzamento e o ponto principal: contrato **antes** da punição é uma história; contrato **durante** a punição é a que merece verificação.
2. **O que o cruzamento mostra.** Uma frase com o resumo: quantas empresas têm sanção vigente e contrato, quanto somam, quantas têm sanção que alcança o Estado e em quantas há contrato durante a sanção. Embaixo, três abas filtram a lista: **Todas com sanção vigente**, **Só as que alcançam o Estado** e **Só as com contrato durante a sanção**.
3. **A tabela.** Cada linha é uma empresa, com nome e CNPJ (clicando no nome, abre a ficha dela), **Contratos**, **Valor contratado**, **Sanção vigente**, **Alcança o Estado?** e **Contrato antes ou durante a sanção?**. Se a empresa tem mais de uma sanção vigente, a coluna mostra primeiro uma que alcança o Estado e avisa "e mais N"; a lista completa está na ficha. A lista vem ordenada pelo valor e mostra as 300 primeiras; o filtro reduz a lista antes desse corte.

![A tela de Fornecedores sancionados tem um resumo com três abas e uma tabela com a sanção, se ela alcança o Estado e se há contrato durante ela](/assets/manual/cap24-tela.svg)

A data é o ponto mais importante da leitura. A figura abaixo mostra a mesma empresa com dois contratos.

![Contrato assinado antes do início da sanção não é, por si, irregular; o assinado depois merece verificação](/assets/manual/cap24-antes-depois.svg)

#### Exemplo 1: contrato anterior à sanção

*Os nomes e valores abaixo são fictícios, só para ilustrar.* A Empresa Alfa assinou um contrato em 10/11/2025. Em 01/03/2026 recebeu um impedimento que vale para o Estado. Na tabela, ela aparece com **Alcança o Estado?** igual a **Sim**, mas a última coluna diz **1 antes**. O contrato foi assinado quando a empresa ainda não estava punida. Isso não é, por si, irregular. **Próximo passo:** abra a ficha da empresa e confira se o contrato continua em vigor e se houve novos contratos depois.

#### Exemplo 2: contrato depois do início da sanção

*Fictício.* A mesma Empresa Alfa assinou outro contrato em 15/06/2026, três meses depois do início da sanção. A coluna passa a dizer **1 durante a sanção · 1 antes**. Essa é a situação que a tela quer destacar. Ainda assim, ela não prova nada: a data do SIGA pode ser a de um termo aditivo, e o efeito de uma sanção sobre um contrato em vigor depende de análise jurídica. **Próximo passo:** abra o extrato do contrato no Diário e leia a data e a natureza do ato antes de dizer "contratou durante a sanção".

#### Exemplo 3: a armadilha, a sanção que não alcança o Estado

*Fictício.* A Empresa Beta foi suspensa por uma prefeitura de outro estado, e o contrato dela com uma secretaria do Rio é de 2026, depois do início da suspensão. Parece o caso mais grave. Mas a tela mostra **Não, de outro ente** na coluna **Alcança o Estado?**, e a última coluna diz **Não se aplica: a sanção não alcança o Estado**. A comparação de datas só é feita quando a sanção alcança o Estado. A suspensão de uma prefeitura, em regra, vale só para ela, e entra na tela como contexto. **Próximo passo:** leia o órgão que puniu na coluna **Sanção vigente** e trate o caso como contexto, não como impedimento, a menos que a sanção declare abrangência em todas as esferas.

#### Um roteiro em 5 passos

1. Abra **Fornecedores sancionados** e leia a frase do resumo para ver o tamanho do cruzamento.
2. Clique na aba **Só as que alcançam o Estado** e depois, se quiser, em **Só as com contrato durante a sanção**.
3. Em cada empresa, leia a coluna **Sanção vigente** (tipo, órgão que puniu e período).
4. Clique no nome da empresa para abrir a ficha e ver os contratos.
5. Antes de afirmar qualquer coisa, confira o extrato do contrato no Diário e verifique se a data é a da assinatura ou a de um aditivo.

As seções a seguir explicam em detalhe as regras do cruzamento e do alcance da sanção, para quem precisa conferir os números.

A página **Fornecedores sancionados** (`/painel/sancionados`) cruza o cadastro federal de empresas punidas — CEIS, do
Ministério da Transparência, e CNEP, das sanções da Lei 12.846 — com os contratos do Portal de Compras do Estado. Ela
responde a uma pergunta que a ficha da empresa não responde sozinha: **quem contrata com o Estado está impedido de
contratar?** É leitura pura: não cria fator, não altera peso e não muda o score de nenhuma empresa.

**Por que a data importa.** Estar sancionado e ter contrato não é, por si, irregular: o contrato pode ser anterior à
punição. O que merece verificação é o inverso — contrato **assinado depois** do início da sanção. A página separa as duas
situações e mostra, em cada empresa, quantos contratos são de antes e quantos são de durante a sanção. Como a lista só tem sanção
vigente, todo contrato assinado depois do início cai durante ela. Até 22/12/2026 o filtro procurava, por engano, contrato assinado
depois do fim da sanção e dava sempre zero. A comparação de datas só é feita para sanção que alcança o
Estado; para as demais, a coluna diz "Não se aplica: a sanção não alcança o Estado" (desde 04/12/2026; antes dizia, por engano,
"Anterior à sanção"). Com mais de uma sanção vigente, a coluna mostra primeiro uma que alcança o Estado e avisa quantas há a mais.

**Alcance da sanção.** A regra é a mesma da ficha (`Empresas::alcancaEstado`) e não existe uma segunda: inidoneidade vale
para toda a Administração; impedimento e suspensão valem, em regra, só para o ente que sancionou (Lei 14.133, art. 156,
§§ 4º e 5º), salvo abrangência declarada em todas as esferas, ou quando o próprio Estado do Rio sancionou. Por isso a
coluna “alcança o Estado?” existe: sanção federal de outro ente entra como contexto, não como impedimento.

**O que a página não faz.** Não conclui ilegalidade: o SIGA traz a data de contratação, que pode ser a de um termo aditivo,
e o efeito de uma sanção sobre contrato em vigor depende de análise jurídica. Também não substitui a consulta ao processo:
o painel mostra o encontro entre duas bases públicas, e é isso que ele prova.

### 24.1 CADIM da ALERJ (desde 18/12/2026)

#### Em palavras simples: o que é o CADIM

Pense no quadro de avisos da portaria de outro prédio, o da Assembleia Legislativa (ALERJ), com os nomes dos fornecedores que ela puniu. O **CADIM** é esse quadro: o Cadastro de Inadimplentes da ALERJ, publicado no portal de transparência dela. A seção "CADIM da ALERJ", logo abaixo da lista federal, confere esse quadro contra o Portal de Compras do Estado. Pergunta que ela responde: **alguma empresa punida pela ALERJ tem contrato com o Estado, e a punição vale para o Estado?**

#### Por que isso importa

Cada ente cuida do seu cadastro, e a punição de um nem sempre vale para os outros. Ver os dois quadros lado a lado, o federal e o da ALERJ, evita que um fornecedor punido passe despercebido, mas também evita acusar à toa: **suspensão vale para o órgão que puniu**; só **inidoneidade e proibição de contratar** alcançam o Estado. A seção é contexto, **fora do score**.

#### O que a seção não é

Não acusa ninguém e não muda o score, a fila nem os padrões. Não mostra pessoa física: a página da ALERJ traz, sob o rótulo "CNPJ", também CPF de pessoas físicas, e o painel **não guarda esses registros** (nem o nome, nem o documento). A página da ALERJ também pode mudar ou falhar: sem dados confiáveis, a carga é recusada e fica a anterior.

#### As palavras que aparecem na seção

| Palavra | O que quer dizer |
| --- | --- |
| CADIM | Cadastro de Inadimplentes da ALERJ, com as sanções que ela aplicou a empresas |
| Tipo da sanção | Como a ALERJ escreve: inidoneidade, proibição de contratar, suspensão, advertência, multa |
| Situação | "Vigente" ou "Encerrada", como a página mostrava no dia da carga; com data de fim, vale a data |
| Alcança o Estado? | **Sim** para inidoneidade e proibição de contratar; **Não** para suspensão, advertência e multa, que valem para o órgão que puniu |
| Contrato durante a sanção | Contrato assinado depois do início de uma sanção que alcança o Estado e dentro da vigência dela |

#### Como a seção está organizada

1. **Aviso.** "Sanções do Cadastro de Inadimplentes da ALERJ, publicado no portal de transparência da Assembleia, lido em (data da carga). Só pessoa jurídica: a página da ALERJ também traz pessoas físicas, que o Lupa não guarda. Suspensão vale para o órgão que puniu; inidoneidade e proibição de contratar alcançam o Estado. No score: inidoneidade e proibição vigentes contam como sanção vigente; as demais, como sanção anterior. Suspensão aplicada pela ALERJ não impede contrato com o Executivo."
2. **Resumo e filtros.** Quantos registros de pessoa jurídica há no CADIM, quantas empresas têm contrato no SIGA, quantas têm sanção que alcança o Estado e em quantas há contrato durante a sanção. Os filtros são links (`?cadim=`): Todas, Só as que alcançam o Estado, Só as com contrato durante a sanção. Lista vazia diz o motivo: base não carregada ou filtro sem resultado.
3. **A tabela.** Uma linha por empresa, ordenada pelo valor contratado, com a empresa ligada à ficha, contratos, valor e todas as sanções do CNPJ (tipo, vigência, processo).
4. **Na ficha da empresa**, etapa 03, o CADIM sai na lista comum de **Sanções**, com a fonte "ALERJ (CADIM)", tipo, situação, processo, vigência e se alcança o Estado. Não há mais bloco separado.

#### Exemplo: a suspensão que não alcança o Estado

*Os nomes são fictícios.* A Empresa Gama aparece no CADIM com suspensão temporária vigente e tem contrato com uma secretaria do Rio. Parece grave, mas a tela diz **Não** em "Alcança o Estado?": a suspensão vale para o órgão que puniu, no caso a ALERJ. **Próximo passo:** leia o tipo e o órgão antes de qualquer conclusão. Já uma proibição de contratar vigente, com contrato assinado depois do início, merece abrir a ficha e conferir o extrato.

#### Um roteiro em quatro passos

1. Abra **Fornecedores sancionados** e role até "CADIM da ALERJ".
2. Use o filtro "Só as que alcançam o Estado".
3. Em cada empresa, leia o tipo da sanção, a vigência e o processo; abra a ficha.
4. Antes de afirmar qualquer coisa, confira o processo na ALERJ (link no bloco da ficha) e o extrato do contrato.

**Como os dados chegam.** `tools/doerj_alerj_cadim.py --carregar`, no cron diário depois das emendas, lê a página `licitacoes/empresas-sancionadas` do portal de transparência da ALERJ. A paginação do site falha (as páginas seguintes respondem 200 com o aviso "Não foi possível consultar o CADIM"), então o coletor pede um tipo de sanção por vez, com os valores do filtro do próprio site, e pausa 2 s entre pedidos. **200 não é sucesso:** a carga inteira é recusada, e a tabela anterior continua, se alguma página tem o aviso de erro ou não é a do portal, se há registro sem nome, documento ou tipo, ou se o total lido é menor que 30 ou que 80% da carga anterior. Medido em 18/12/2026: 48 registros, dos quais 22 de pessoa jurídica (CNPJ com dígito verificador válido) e 26 de pessoa física, descartados.

**Limites.** O CNPJ é o do registro, sem agrupar filiais. A situação "Vigente" é a do dia da carga; para o fim da vigência o painel usa a data. A data do contrato no SIGA pode ser a de um termo aditivo. **No score (desde 18/12/2026, RF-CAD-7).** Inidoneidade e proibição de contratar vigentes dão `sancao_vigente`; qualquer outro registro (suspensão, advertência, multa, ou já encerrado) dá `sancao_anterior`; contrato assinado durante inidoneidade ou proibição ganha `sancionada_na_assinatura`; todo registro conta para `sucede_sancionada`; o selo de sancionada acende com o vigente que alcança. Decisão do usuário: suspensão aplicada pela ALERJ (Lei 8.666, art. 87, III) não impede contrato com o Executivo, porque vale para o órgão que puniu e a ALERJ é outro Poder. Medido em 18/12/2026, antes de ligar: nenhum score de empresa ou contrato muda hoje (as quatro empresas do CADIM no universo já tinham fator de sanção por outra fonte; os seis contratos de 2013–2014 foram assinados durante suspensão); o CADIM passa a valer para casos novos. No teste retroativo só conta o registro com início até a data de corte. O CADIM não entra em padrão nem rede, e o fator `socio_sancionado` não o usa (o CADIM não guarda CPF).

## 25. Prazos críticos

### Em palavras simples: para que serve a tela de Prazos críticos

Pense na gaveta de contas de uma casa: a luz vence dia 10, o condomínio já venceu, e há um carnê em que ninguém achou a data. A tela de Prazos críticos faz esse papel com os contratos e as atas do Estado. Ela separa o que vence nos próximos dias, o que já venceu há pouco e o que está sem data. Pergunta que a tela responde: **algum contrato ou ata está perto de vencer, já venceu, ou tem uma data que não bate?**

#### Por que isso importa

Um contrato vencido, ou perto de vencer, pode ser sinal de que o órgão deixou passar o prazo, ou de que o serviço continua sendo prestado sem cobertura. Mas há explicações comuns e inocentes: o contrato pode ter sido encerrado por rescisão, a renovação pode estar a caminho, ou a data publicada pode ser a do contrato original e não a do último aditivo. A tela não diz qual das situações é a verdadeira. Mostra onde começar a procurar.

#### O que a tela não é

Ela não acusa ninguém e **não muda o score** de empresa ou de contrato: prazo é fato administrativo, não indício de irregularidade. Não registra providência, responsável nem reunião, e não mede pagamento, execução de obra ou saldo. Os dados vêm dos contratos e atas lidos do Diário Oficial e dos registros do PNCP, o portal federal de contratações. Contrato que não foi publicado ou reconhecido não aparece. A tela também não é "tempo real": a carga é diária, e recarregar a página não antecipa os dados.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Pasta | O órgão do Estado a que o contrato pertence. Começa em **Todas as pastas** e pode ser reduzida a uma secretaria ou a outra pasta |
| Janela | O período olhado: 90 dias para trás e 90 para a frente, a partir de hoje. Contrato com fim fora dessa janela não entra na tela |
| Vigência / Fim | Vigência é o período em que o contrato vale. **Fim** é a data em que termina, a do último instrumento que trouxe um prazo |
| Instrumento | O contrato ou a ata, com o número e o processo. Original e aditivos ficam juntos num só item |
| Vencidos nos últimos 90 dias | Contratos cujo fim já passou, mas há menos de 90 dias |
| Vencem em até 30 / 60 / 90 dias | Contratos que ainda valem e terminam dentro desse prazo. Os números são cumulativos: quem vence em 20 dias conta em "até 30", "até 60" e "até 90" |
| Sem vigência lida | O sistema não achou a data de fim no texto. **Não é o mesmo que vencido**: é dado que falta |
| Serviço continuado | Selo que aparece quando o texto do objeto diz isso de forma explícita ("serviço continuado", "serviço contínuo", "execução continuada"). É indício, não classificação jurídica |
| Obra | Selo que aparece quando o texto do objeto fala de obra, reforma ou construção. A tela não calcula quanto falta executar |
| Data inconsistente | O fim vem antes da assinatura ou do início. Pode ser erro de leitura ou da origem |
| PNCP | O portal federal de contratações. A tela lista registros dele publicados antes da data de assinatura que ele mesmo informa |

#### Como a tela está organizada

1. **Abertura.** O título, a **Pasta** em uso, a data do Diário mais recente e quantos contratos e atas estão na janela, com quantos estão sem vigência lida.
2. **De que se compõe o total (12/12/2026).** Uma frase abaixo da abertura diz que os contratos e atas na janela são a soma de vencidos nos últimos 90 dias, a vencer em até 90 dias (os de 30 e 60 estão dentro destes), sem vigência lida e com datas invertidas; ela só aparece quando a conta fecha com o total. A agenda de prazos conhecidos (vencidos, 30, 60, 90 e continuados) fica separada do bloco **Para sanear** (sem vigência lida e datas invertidas), que é fila de conferência de dados, não prazo a cumprir. As contagens não mudaram.
2. **Seis números em cartões e três números menores.** Cada cartão é um atalho para a lista: **vencidos nos últimos 90 dias**, **vencem em até 30 dias**, **até 60**, **até 90**, **sem vigência lida** e **serviços continuados na janela**. Abaixo deles, uma linha com as **obras na janela** (sem saldo calculado), as **datas invertidas no Diário** e as **publicações do PNCP antes da assinatura**.
3. **Filtros.** Escolha a **Janela**, o **Tipo** (contrato ou ata de registro de preços), a **Pasta** e, se quiser, escreva na **Busca** (número, objeto, processo ou parte). As caixas **Só serviço continuado** e **Só obra** estreitam ainda mais. Clique em **Aplicar**; **Limpar** volta ao início.
4. **Gráfico "Vencimentos por mês".** Barras empilhadas por urgência: **Já venceu**, **Até 30 dias**, **31 a 60 dias** e **61 a 90 dias**. O que está sem vigência lida não entra nas barras.
5. **Tabela "O que pede verificação".** Uma linha por contrato ou ata, com **Situação** ("vence em 18 dias", "venceu há 12 dias"), **Instrumento**, **Órgão**, **Objeto**, **Fim** e **Origem**. A figura mostra quatro das seis colunas. Os vencidos recentes vêm primeiro; depois os futuros, do mais próximo ao mais distante.
6. **Inconsistências de data.** A lista dos contratos com data invertida e dos registros do PNCP publicados antes da assinatura, cada um com link para conferir.
7. **De onde vêm estes números.** A data do Diário, da Receita, do SIGA e do PNCP e o botão **Atualizar agora**. No computador, esta parte e as caixas **Serviços continuados**, **Obras** e **Sobre a janela** ficam numa coluna à direita; a figura as empilha.

![A tela de Prazos críticos tem seis números no alto, filtros, um gráfico por mês, a tabela de prazos e a origem dos dados](/assets/manual/cap25-tela.svg)

A janela é o que mais confunde, e a figura abaixo mostra o que entra e o que fica de fora.

![A tela olha 90 dias para trás e 90 para a frente: o que venceu há mais tempo fica fora, e o que não tem data de fim é contado à parte](/assets/manual/cap25-janela.svg)

#### Exemplo 1: um contrato que vence em breve

*Os nomes e datas abaixo são fictícios, só para ilustrar.* A tela mostra a Ata 045/2026 da Secretaria X com **vence em 18 dias**, no selo de **serviço continuado**. Isso significa que a data publicada para o fim da ata está a 18 dias, e o texto do objeto fala em serviço continuado. A tela não sabe se já há renovação em andamento. **Próximo passo:** clique em **Instrumento** para abrir a ficha e, em **Origem**, clique na data do Diário para ler o ato que trouxe esse prazo.

#### Exemplo 2: a armadilha, "sem vigência lida" não é "vencido"

*Fictício.* Você abre a tela e vê três contratos da Fundação Y na faixa **sem vigência lida**. Dá vontade de ler como "contratos sem prazo, portanto vencidos". Não é isso. Em geral, esses itens são aditivos ou apostilamentos que não repetem o prazo do contrato original, e o sistema não encontrou a data. O contrato pode estar em vigor, vencido ou encerrado: a tela não sabe. Eles ficam fora do gráfico e da conta de vencidos. **Próximo passo:** abra o instrumento, procure o contrato original e leia o prazo no Diário.

#### Exemplo 3: uma data que não bate

*Fictício.* O Contrato 77/2026 do Hospital Z aparece com o selo **data inconsistente**: o fim está antes da assinatura. Parece um contrato "voltando no tempo", mas pode ser um erro na publicação ou na leitura do texto. Por isso a tela não dispara o alerta de vencimento para esse caso. Também não é juízo de irregularidade. **Próximo passo:** abra o ato pelo link da seção **Inconsistências de data** e compare as datas com o texto publicado.

#### Exemplo 4: uma obra sem saldo

*Fictício.* A Empresa Gama aparece com o selo **obra** num contrato da Secretaria X que vence em 25 dias. A tela mostra a vigência, mas não diz quanto da obra foi feito nem quanto foi pago, porque o Diário publica o valor contratado e não a execução. **Próximo passo:** consulte o processo da obra para saber o andamento; a tela só mostra que o prazo está perto.

#### Um roteiro em 6 passos

1. Abra **Prazos críticos** e confira a **Pasta**. Mude para o seu órgão, se for o caso.
2. Olhe os seis cartões. O de **vencem em até 30 dias** costuma ser o mais urgente.
3. Clique no cartão que interessa, ou ajuste a **Janela** nos filtros, e clique em **Aplicar**.
4. Leia a tabela de cima para baixo. A coluna **Situação** diz quantos dias faltam, ou há quanto tempo venceu.
5. Clique no **Instrumento** para abrir a ficha e na data da **Origem** para ler o ato no Diário.
6. Em itens com **data inconsistente** ou **sem vigência lida**, não conclua nada: abra o ato e confira a data na publicação.

As seções a seguir explicam em detalhe as regras de cálculo, a medição em produção e os limites da tela, para quem precisa conferir os números.

A página **Prazos críticos** (`/painel/prazos`) é a leitura operacional do acervo: mostra o que vence, o que venceu, o que não tem vigência lida e o que está inconsistente na origem. Entra no manual na versão 1.7, em 03/12/2026, já publicada. A página restrita cobre **todas as pastas do Estado**; a pública `/prazos` continua no recorte SECTI. Não cria fator, não altera peso e **não muda o score** de empresa ou contrato.

**Pergunta que responde.** Antes de verificar uma empresa, a equipe precisa saber se um contrato ou uma ata vence nos próximos dias, se já venceu sem rescisão publicada e se a data publicada é coerente. A página responde isso com o ato de origem ao lado de cada linha; não registra providência, responsável ou reunião.

**Fonte e regra.** A base é `contratacao_instrumento`, o mesmo derivado do Diário que alimenta `/contratos`; o agrupamento é `Contratacoes::agruparContratos`: **um item por contrato ou ata** (entidade + processo + tipo + número), com original e aditivos juntos, e vale o último instrumento que trouxe `fim`. Sem processo e sem número, cada ato é um item, porque a ausência de identidade não prova que são o mesmo contrato. A página também lê `pncp_contrato` para a inconsistência de publicação.

**Pasta.** O filtro "Pasta" começa em **Todas as pastas** e permite escolher SECTI e vinculadas, só SECTI, uma vinculada ou uma pasta do Estado. Para as pastas fora da SECTI, o órgão é `orgao_slug`, canonicalizado por `Empresas::canonico`; a lista de pastas reconhecidas é a mesma da aba Órgãos (`Empresas::pastas()`). A consulta já restringe a janela de atenção no SQL (fim nulo, entre −90 e +90 dias, ou data invertida), para não carregar o acervo inteiro.

**Janela de atenção.** O padrão é de 90 dias: vencidos nos últimos 90 dias e futuros em até 90. `ate30`, `ate60` e `ate90` são cumulativos. Contrato com fim fora dessa janela **não entra nesta tela**; ela é de atenção corrente, não inventário. **Sem vigência lida não é vencido**: é dado que falta, contado à parte. Rescisão publicada não entra na conta.

**Gráfico.** A página mostra **Vencimentos por mês**, com barras empilhadas por urgência (já venceu, até 30, 31 a 60, 61 a 90), contagem, legenda e descrição para leitor de tela. É inspirado no gráfico de `/prazos`; os números do gráfico são os do filtro, e a tabela abaixo é a lista completa. Sem vigência lida não entra na barra.

**Serviço continuado.** O selo "serviço continuado (texto do objeto)" só aparece quando o objeto diz, de forma explícita, "serviço continuado", "serviços continuados", "serviço contínuo", "serviços contínuos" ou "execução continuada", inclusive com "de natureza" no meio (`Prazos::servicoContinuado`). É indício de classificação, **não classificação jurídica**: o contrato pode ser continuado sem essa frase, e a frase pode aparecer em objeto que não é. A tela manda conferir o contrato.

**Obra.** O selo "obra (texto do objeto)" vem de `Empresas::categoriaObjeto`, que reconhece radicais como obra, reforma, engenharia, constru, pavimenta, drenagem e edificação, sem "mão de obra". A página **não calcula saldo a executar**, medição ou pagamento: o extrato publica valor contratado, não execução. Saldo exigiria SIAFE-Rio ou medição no SIGA, que o painel não tem; o número não é inventado.

**Inconsistência de data.** A página acusa `fim < assinatura` ou `fim < início` no instrumento que forneceu a vigência (um aditivo pode ter assinatura posterior à do original; comparar com a do original daria falso positivo). Também lista os registros do PNCP com `DATE(publicacao) < assinatura`, o mesmo critério de `PncpPublicacao::atraso` (status `inconsistente`). É erro de leitura ou de origem que **impede o alerta**: o contrato conta no total e em inconsistências, mas fica fora das faixas de vencimento e das listas por janela (desde 07/12/2026; antes contava também em "até 30 dias"). Não é juízo de irregularidade.

**Contrato prorrogado.** A consulta traz o histórico inteiro dos processos que entram na janela, inclusive o aditivo publicado com fim depois dela; vale o fim do instrumento mais recente com fim. O contrato que um aditivo prorrogou para fora da janela sai da tela (desde 07/12/2026; antes aparecia vencendo com o fim antigo).

**Cache.** A tela é calculada uma vez por pasta e por dia e refeita quando chega edição nova do Diário ou carga nova do SIGA, do PNCP ou da Receita; **Atualizar** refaz na hora.

**Origem e atualização.** Cada linha traz a data do Diário e o link para `/ato/{id}`. O bloco "De onde vêm estes números" mostra a última edição do Diário (`Acervo::ultimaEdicao`), a edição da Receita (`empresa_receita.edicao`), a extração do SIGA (`siga_extracao`) e a coleta do PNCP (`pncp_contrato.coletado`). O cálculo é cacheado por dia e pela última edição (`Interno::emCache`); "Atualizar agora" (`?atualizar=1`) força o recálculo. **Não há atualização a cada dois minutos**: a carga é diária, e recarregar a tela não antecipa a carga. O que muda de minuto a minuto é a hora do cálculo, não o dado.

**Medição na base de prova (03/12/2026).** A fixture de `tests/provar_prazos.php` tinha 8 itens (7 sem rescisão), 1 vencido nos últimos 90 dias, 3 vencendo em até 30 dias, 4 em até 60 e em até 90, 1 sem vigência lida, 4 serviços continuados, 1 obra na janela, 1 data invertida e 1 publicação do PNCP antes da assinatura. O gráfico mensal do filtro padrão tinha 5 vencimentos, com máximo de 3 numa barra. É número de prova, **não de produção**; a tela mostra o número da pasta e da janela ao abrir.

**Medição em produção (03/12/2026, depois do backfill).** Com "Todas as pastas", a tela tinha **20.296 itens**, **19.418 sem rescisão**, **1.858 vencidos nos últimos 90 dias**, **745 até 30**, **1.200 até 60**, **1.628 até 90**, **15.877 sem vigência lida**, **238 serviços continuados**, **152 obras**, **56 datas invertidas** e **60 publicações do PNCP antes da assinatura**, em **67 pastas**; Diário até **02/12/2026**. A primeira carga pós-backfill levou **2,5 s**; a página cacheada respondeu em **0,66 s**. O filtro "Casa Civil" respondeu com 123 vencidos e 45 em até 30.

**Backfill de vigência (03/12/2026).** Dos **16.167** grupos sem prazo, **11.274** eram só aditivo/apostilamento/distrato, sem contrato original no grupo; **4.788** tinham contrato ou ata original sem prazo lido; **132** não tinham número, processo nem número no título. O texto já guardado foi relido (`tools/doerj_contratacoes.py --reprocessar`), aceitando rótulos como `PRAZO DE VIGÊNCIA DO CONTRATO`; **359 linhas** tinham data legível e foram preenchidas, e a tela caiu para **15.877** grupos sem vigência. O restante é, em sua maioria, acessório que não repete o prazo; o vínculo com o contrato original fica para a etapa seguinte. Nenhuma data existente foi sobrescrita; o backup foi `<trabalho>/backups/doerj-20261203-091616.sql.gz`.

**Limites.**

- Cobertura só do que foi lido do Diário e do PNCP; contrato não publicado ou não reconhecido não aparece.
- O painel não vê SIAFE-Rio, medição, pagamento, execução física nem os autos do SEI.
- "Serviço continuado" e "obra" são texto do objeto; objeto truncado ou genérico pode escapar.
- Data invertida pode ser erro da origem; a página aponta o ato para conferência.
- Pasta que o painel não reconhece como órgão do Estado fica fora da lista e do "Todas"; contrato sem `entidade_sistema` e sem `orgao_slug` reconhecido não entra no recorte de todas as pastas.
- A maior parte do "sem vigência lida" é acessório (aditivo/apostilamento) que não repete o prazo, não data que o Diário deixou de publicar. O backfill só recupera o que o texto já guardado permite; não coleta PDF novo, não faz OCR e não inventa prazo.
- Não há cadastro de ofícios, respostas, reuniões ou providências: isso exigiria fonte e rotina que o projeto não tem.
- A página não é tempo real e não promete atualização de dois minutos.

**Por que fica fora do score.** Prazo é fato administrativo, não indício de irregularidade. Um contrato vencendo ou uma data invertida não tornam a empresa mais ou menos suspeita; por isso nada aqui entra em `Empresas::PESOS` ou `PESOS_CONTRATO`.

## 26. Fluxos de contratação

### Em palavras simples: para que serve esta tela

Pense no dinheiro que um órgão do Estado gasta com contratos em um ano como um bolo. Cada empresa contratada fica com uma fatia. A tela de Fluxos mostra **quem ficou com cada fatia do bolo deste ano e quanto essa fatia mudou em relação ao ano anterior**.

A pergunta que ela ajuda a responder é: **alguma empresa passou a receber, de repente, uma parte bem maior do dinheiro de um órgão?** Quando isso acontece, vale a pena olhar com calma. Pode haver uma boa explicação, como um serviço novo, uma emergência ou a única empresa capaz de fornecer aquele item. Também pode ser sinal de que as contratações estão sendo dirigidas para a mesma empresa. A tela não diz qual das duas é verdade. Ela mostra onde começar a procurar.

**O que a tela não é.** Ela não acusa ninguém e não mede dinheiro pago: mostra o valor dos contratos registrados no SIGA, o sistema de compras do Estado. Também não muda a nota de risco de nenhuma empresa no painel (peso zero).

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Unidade | O órgão ou setor do Estado que fez a contratação, como uma secretaria, uma fundação ou um hospital |
| Fornecedor | A empresa contratada, identificada pelo CNPJ. Filiais da mesma empresa aparecem separadas |
| Instrumento | Cada contrato registrado no SIGA, com seu código, data e valor |
| Participação | A fatia do fornecedor: quanto ele recebeu em contratos dividido pelo total que a unidade contratou, em porcentagem |
| Variação (pontos percentuais, p.p.) | Quanto a fatia mudou de um ano para o outro, em pontos percentuais. Passar de 10% para 25% é um ganho de 15 p.p. |
| Estável | Variação de até 0,05 p.p., para mais ou para menos |
| Sem ano anterior | A unidade não tinha contratos no ano anterior, então não há com o que comparar |
| Fatia da unidade | A participação da empresa no valor contratado pela unidade |

#### Como a tela está organizada

1. **Filtros, no alto.** Escolha o ano, a unidade (ou **Todas**), o número mínimo de contratos por empresa e a ordem da lista. Clique em **Aplicar**.
2. **Gráfico de halteres.** Cada empresa ocupa uma linha, numa régua de 0% a 100% do que a unidade contratou. O **círculo vazio** marca a fatia da empresa no ano anterior; o **círculo cheio**, no ano atual. Um traço liga os dois: verde e para a direita quando a empresa ganhou espaço, cinza e para a esquerda quando perdeu. À direita, os números escritos ("0,0% → 94,2%") e a variação ("+94,2 p.p."). Clique no nome de uma empresa para ver os contratos dela.
3. **Tabela "Unidades e fornecedores".** Cada linha é uma dupla unidade + empresa, com o número de contratos, o valor deste ano, a fatia do ano anterior, a fatia atual e a variação (as colunas trazem os anos da tela, como "Participação em 2025").
4. **Detalhe da empresa.** Ao clicar em uma empresa, aparecem os totais dos dois anos e a lista de contratos (código SIGA, data, valor e número do processo). **Abrir ficha** leva à ficha completa da empresa no painel.

**Aviso de total (12/12/2026).** Se o total da unidade subir ou cair 50% ou mais entre os dois períodos, a tela mostra os dois valores e pede para conferir os instrumentos e a cobertura dos dois períodos antes de interpretar as variações de participação: com um total muito pequeno, qualquer fatia parece enorme.

![A tela de Fluxos em quatro partes: filtros, gráfico de halteres, tabela e detalhe com os contratos](/assets/manual/fluxos-tela.svg)

#### Exemplo 1: uma empresa que cresceu muito

*Os nomes e valores abaixo são fictícios, só para ilustrar.*

A Secretaria X contratou R$ 10 milhões em 2025. A Empresa Alfa ficou com R$ 1 milhão desse total, uma fatia de 10%. Em 2026, a secretaria contratou R$ 8 milhões, e a Alfa ficou com R$ 4 milhões, uma fatia de 50%.

Na tela, com a ordem **Ganho de participação**, a Alfa aparece no topo da lista com **+40 p.p.** Ao clicar no nome, a pessoa vê que, dos R$ 4 milhões, R$ 3,5 milhões vieram de um único contrato emergencial assinado em março. O próximo passo é abrir esse processo e ler a justificativa da emergência: houve mesmo uma situação imprevista? Outras empresas foram consultadas? O preço foi comparado?

#### Exemplo 2: a fatia cresceu porque o bolo diminuiu

*Fictício.* A Fundação Y contratou R$ 10 milhões em 2025, e a Empresa Beta ficou com R$ 1 milhão (10%). Em 2026, a fundação contratou só R$ 2 milhões, e a Beta ficou com R$ 800 mil (40%).

![A fatia da Beta subiu de 10% para 40% porque o total da Fundação Y caiu de R$ 10 milhões para R$ 2 milhões; em reais, a Beta recebeu menos](/assets/manual/fluxos-bolo.svg)

A Beta ganhou 30 p.p. de participação, mas recebeu **menos** dinheiro do que no ano anterior. O que mudou foi o total da fundação, que caiu muito. Antes de desconfiar da empresa, a pergunta certa é por que a unidade contratou tão menos neste ano. Por isso, compare sempre a fatia **e** o valor em reais.

#### Exemplo 3: muitos contratos pequenos com a mesma empresa

*Fictício.* Ao ordenar por **Número de instrumentos** e escolher o mínimo **5**, aparece a Empresa Gama com 14 contratos no Hospital Z, todos de valor parecido e com poucos dias de diferença entre eles.

Isso pode ser normal, como compras mensais de um mesmo material. Também pode indicar uma compra grande dividida em várias pequenas, o que às vezes serve para evitar uma licitação. Abra os contratos, veja se o objeto é o mesmo e se as datas e os processos se repetem.

#### Exemplo 4: as maiores carteiras de uma unidade

*Fictício.* Quem quer entender para onde vai o dinheiro de uma secretaria escolhe essa secretaria em **Unidade** e ordena por **Valor registrado**. O gráfico mostra as maiores empresas daquela unidade, e a tabela mostra quanto cada uma recebeu. É uma boa primeira leitura antes de ir a fundo em qualquer caso.

#### Um roteiro em cinco passos

1. Escolha o ano e deixe a unidade em **Todas**.
2. Ordene por **Ganho de participação** e escolha **2** no mínimo de contratos, para evitar casos de um contrato só.
3. Olhe as primeiras linhas: qual empresa ganhou mais fatia, e em qual unidade?
4. Clique na empresa e veja se o ganho vem de um contrato grande ou de vários.
5. Anote os números de processo e leia os processos no SEI. Só ali se descobre o porquê.

As seções a seguir explicam em detalhe as regras de cálculo, para quem precisa conferir os números.

### 26.1 Como começar uma verificação

Em **Acompanhar → Fluxos**, escolha o ano, mantenha **Todas** em Unidade e ordene por **Ganho de participação**. Para procurar mudanças sustentadas por mais de um instrumento, selecione **2** em **Mínimo de instrumentos por par** e clique em **Aplicar**. Cada linha da tabela corresponde a uma unidade do SIGA e a um CNPJ completo de fornecedor. Um mesmo fornecedor pode aparecer em várias linhas.

O mínimo de **1**, **2** ou **5** se aplica à quantidade de instrumentos do par no período atual. A ordenação por **Número de instrumentos** ajuda a encontrar contratações recorrentes. A ordenação por **Valor registrado** revela as maiores carteiras em reais. A tabela apresenta 25 pares por página. Ao selecionar uma unidade, a lista e o gráfico passam a tratar dela.

**Medição de 03/12/2026.** A consulta encontrou 637 pares com pelo menos dois instrumentos no período atual e base de comparação nos dois períodos. A tabela também admite pares sem base anterior. O número de pares varia conforme o ano, os filtros e a carga disponível.

### 26.2 Quais registros entram

A data de contratação no SIGA determina o período. Um ano encerrado é comparado ao ano civil anterior completo. Para o ano corrente, ambos começam em 1º de janeiro e terminam no mês e dia da consulta. Em 03/12/2026, portanto, o período anterior terminou em 03/12/2025. Se a consulta ocorre em 29 de fevereiro, a comparação anterior termina em 28 de fevereiro.

O cálculo soma o valor total de cada código de instrumento com valor positivo, unidade informada e situação **Ativo** ou **Encerrado** na carga disponível. Uma revisão de valor ou situação pode alterar a série histórica. O cadastro da Receita identifica as sociedades limitadas e anônimas que aparecem na lista. Para o total da unidade, entram todos os fornecedores que atendem aos critérios do SIGA. O filtro mínimo e a página da tabela preservam esse total. Filiais com CNPJs completos diferentes são contadas separadamente.

### 26.3 Como ler a variação

Para cada período, divida a soma registrada para o fornecedor pela soma registrada para toda a unidade e multiplique por 100. A **variação em pontos percentuais (p.p.)** é a participação atual menos a anterior. Quando a unidade tem uma base anterior positiva e o fornecedor não tem instrumento elegível naquele período, sua participação anterior é zero. **Sem base** indica que faltou um total positivo da unidade para calcular o percentual. Com ordenação por ganho, esses pares aparecem depois dos comparáveis.

> **Exemplo fictício.** Em um ano, um fornecedor recebeu contratos que somavam R$ 1 milhão em uma unidade que contratou R$ 10 milhões. Sua participação foi de 10%. No período seguinte, os contratos somaram R$ 800 mil e o total da unidade caiu para R$ 2 milhões. A participação subiu para 40%, um ganho de 30 p.p., embora o valor registrado tenha caído R$ 200 mil. A primeira pergunta é o que mudou no conjunto de contratações da unidade.

### 26.4 Como ler o gráfico de halteres

O gráfico se chama **Quem ganhou espaço na unidade**, e o nome da unidade aparece logo abaixo do título. Com **Todas** selecionado, é a unidade do primeiro par da lista ordenada. Dentro dessa unidade, o gráfico mostra até seis sociedades, escolhidas na ordem da lista, isto é, na ordem escolhida em **Ordenar por**. Com a ordenação por **Ganho de participação**, o gráfico mostra quem mais ganhou espaço, como na tabela. A seleção respeita o filtro de mínimo de instrumentos, e o gráfico não reordena as empresas por valor.

O texto de apoio informa o total contratado pela unidade em cada período, com as datas exatas. Cada empresa ocupa uma linha com uma régua de escala fixa, de 0% a 100% do total da unidade, com marcas em 0, 25, 50, 75 e 100%. O círculo vazio fica na participação do período anterior e o círculo cheio na do período atual. O traço entre os dois é verde quando a participação subiu e cinza quando caiu. Sob o nome aparece o valor registrado no período atual; à direita, os dois percentuais e a variação em pontos percentuais. **Sem ano anterior** indica que a unidade não tinha total anterior positivo; nesse caso só o círculo cheio é desenhado. Ao passar o mouse sobre a régua, o navegador mostra os dois percentuais.

A linha **Demais fornecedores** reúne o saldo da unidade: o total de cada período menos a soma das empresas mostradas, inclusive os fornecedores fora dos filtros. Aparece quando o saldo é positivo em algum dos dois períodos e não tem link. A variação aparece com sinal quando passa de 0,05 p.p. para mais ou para menos; entre esses valores, aparece **estável**; sem base, **sem base**. Abra o nome de uma empresa para conferir os instrumentos dos dois períodos.

### 26.5 Do indício ao processo

Clique no nome da empresa no gráfico ou no fornecedor da tabela. O detalhe identifica a unidade e o CNPJ e mostra, para cada período, o total do fornecedor, o total da unidade e a participação. Em **Instrumentos dos dois períodos**, cada linha traz o código SIGA, a data de contratação, o valor registrado e, quando disponível, o processo. **Abrir ficha** leva à ficha da empresa para consultar o contexto cadastral.

Para conferir uma concentração, veja primeiro se ela decorre de um instrumento grande ou de vários. Localize os processos, compare objetos e modalidades e verifique se houve aditivos, reorganização da unidade ou queda do total contratado. A tela descreve contratações registradas no SIGA estadual. Para apurar desembolso, consulte também os registros de execução financeira. O ganho de participação orienta a escolha do que examinar e tem peso zero na pontuação do painel.

## 27. Auditoria das regras

### Em palavras simples: para que serve esta tela

Pense na receita de um bolo vendido numa padaria. O cliente vê o bolo pronto; o fiscal da vigilância sanitária quer ver a receita: quais ingredientes entram, em que ordem e o que faz a massa ser descartada. A tela de Auditoria é **a receita do painel**. Ela mostra, em desenhos e numa lista, **como o painel decide quem entra na fila, o que marca cada fator, quanto ele pesa e o que tira um caso da conta**.

A pergunta que ela ajuda a responder é: **a regra que o painel aplica é a regra que deveria aplicar?** Um controlador, um auditor ou outro sistema pode ler cada regra, ver onde ela está escrita no código e conferir se faz sentido. Se encontrar algo estranho, tem o endereço exato para apontar.

**O que a tela não é.** Ela não diz se um caso concreto está certo ou errado; para isso existem as fichas, os processos no SEI e o Diário. Não muda a nota de risco (score), a ordem da fila nem nenhuma marcação feita pelos analistas: é só leitura. E não substitui o código: quando o desenho e o código discordam, vale o código, e um teste automático avisa a equipe para corrigir o desenho.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Fluxograma | Desenho com caixas e setas que mostra o caminho de uma decisão, passo a passo |
| Regra | Uma decisão do painel escrita no código, como "empresa punida pelo governo federal, com punição ainda valendo para o Estado, ganha um indício" |
| Código da regra | Etiqueta curta, como **EMP-23**: três letras do tema e um número. Aparece entre colchetes nos fluxogramas e na primeira coluna do catálogo |
| Catálogo | A lista de todas as regras, com título, o que a regra faz, o efeito e onde está no código |
| Onde no código | O arquivo, a linha e a função em que a regra está escrita. A linha é conferida por teste a cada mudança |
| Cobertura | A prova de que nada ficou de fora: cada parte do código usada pelas telas aparece com a regra que ela aplica, ou com a nota de que só arruma a aparência da tela |

#### Como a tela está organizada

1. **Lista à esquerda.** Em **Documentos**, "Como auditar" e os 17 documentos, um por assunto (acesso, score por empresa, fatores, contratos, revisão, órgãos, prazos e os demais). Em **Consultas**, o catálogo, a cobertura e a **Autenticação da peça**. Em **Arquivos**, `regras.json`, `cobertura.json` e `autenticacao.json` para outros sistemas e a **Visão interativa**, que abre em outra aba um desenho de todo o sistema: de onde vêm os dados, onde ficam guardados e por onde passam até chegar à tela.
2. **O documento escolhido.** Texto curto e um ou mais fluxogramas. Cada código entre colchetes, como **[EMP-04]**, é um link para a linha do catálogo.
3. **Catálogo de regras.** Escolha um **Tema**, escreva em **Procurar** um código, uma palavra ou um arquivo e clique em **Filtrar**. A linha de apoio diz quantas regras sobraram ("37 de 210 regras") e oferece **limpar**.
4. **Cobertura das telas.** Duas tabelas: as funções do código que as telas chamam e as funções escritas nas próprias telas. Cada uma traz os códigos das regras que a cobrem ou a nota de que só desenha a tela.

![A tela de Auditoria em quatro partes: lista de documentos, fluxograma, catálogo com filtro e cobertura das telas](/assets/manual/auditoria-tela.svg)

#### Exemplo 1: por que esta empresa tem o fator de fracionamento?

*A empresa e os valores são fictícios.* Uma analista vê na ficha da Empresa Delta o fator de fracionamento e quer saber exatamente o que o dispara. Ela abre **Entender → Auditoria**, escolhe o documento **03 · Fatores do score por empresa** e encontra no fluxograma a caixa com **[EMP-23]**. O link leva à linha do catálogo, que descreve a regra, o efeito e o lugar no código (`app/Empresas.php`, função e linha). Com isso ela confere se os contratos da Delta cumprem as condições escritas ali, e não as que ela imaginava.

#### Exemplo 2: outro sistema quer conferir as regras sozinho

*Fictício.* A equipe de um sistema de controle quer comparar as regras do painel com as suas. Em vez de copiar a tela, ela baixa `regras.json` (o catálogo inteiro, com arquivo e linha) e `cobertura.json`. Os dois arquivos só abrem com o link pessoal de acesso ao painel ainda dentro da validade, como as outras telas (Capítulo 2).

#### Exemplo 3: a armadilha da linha que mudou

*Fictício.* Um auditor anota em março que a regra **EMP-04** está na linha 2157 de `app/Empresas.php`. Em maio, abre o arquivo e não acha a regra ali. A regra não sumiu: o código ganhou linhas antes dela. **Cite sempre o código da regra (EMP-04), não o número da linha**; o catálogo da tela traz a linha atual, conferida por teste a cada mudança.

#### Um roteiro em cinco passos

1. Abra **Entender → Auditoria** e leia "Como auditar".
2. Escolha o documento do assunto que você quer conferir, como o score por empresa.
3. Siga o fluxograma de cima para baixo e clique no código de cada caixa que interessa.
4. No catálogo, leia a regra e o efeito e anote o código.
5. Se a regra parecer errada, mande o código e a sua dúvida ao responsável pelo painel. A correção acontece no código e o catálogo acompanha.

As seções a seguir explicam de onde vem o conteúdo da tela e como ele se mantém em dia.

### 27.1 De onde vem o conteúdo

A fonte oficial é a pasta `docs/fluxos` do repositório: um documento por assunto com fluxogramas em Mermaid, o catálogo `regras.json` (210 regras em 06/12/2026) e a classificação `cobertura.json`. O programa `tools/auditoria_painel.py` transforma essa pasta no que a tela lê, em `app/dados/auditoria`: o texto em HTML, os fluxogramas já desenhados como imagens SVG, o índice e cópias dos dois arquivos JSON. Os desenhos são feitos com o mermaid-cli (`python tools/auditoria_painel.py --desenhar`); sem um fluxograma alterado, o programa reaproveita os desenhos existentes.

### 27.2 Como a tela se mantém em dia

Três travas automáticas protegem o conteúdo. `tools/conferir_fluxos.py` procura cada regra no código pelo trecho exato e recalcula a linha; se o trecho mudar ou sumir, falha. `tests/test_fluxos.py` falha quando um código citado num fluxograma não está no catálogo, quando uma chamada das telas não está na cobertura ou quando o total de regras anunciado diverge do catálogo. `tests/test_auditoria_painel.py` falha quando `app/dados/auditoria` fica atrás de `docs/fluxos`.

### 27.3 Acesso e segurança

A tela e os arquivos seguem o mesmo link pessoal das outras telas (regra **ACE-17**). Os desenhos, os três JSON e as duas páginas da Visão interativa só saem por nome de uma lista fechada; qualquer outro nome recebe 404. Cada tipo de arquivo sai com a sua política de segurança: o SVG não roda script, e a Visão interativa roda só o próprio script, sem acesso à rede nem formulário. Esses arquivos não entram no registro de páginas vistas; a tela `/painel/auditoria` entra, como as demais.

### 27.4 Autenticação da peça e ressalvas

Quem vai usar a auditoria fora da equipe (um órgão de controle, uma procuradoria) precisa saber **o que é a peça, quem responde por ela e como conferir que não mudou**. A página **Autenticação da peça** mostra isso: o responsável, a natureza do material, a metodologia, o commit do código citado, o gerador dos diagramas interativos com a versão, a data da geração e o SHA-256 de cada arquivo que a tela serve. Os mesmos dados saem em `autenticacao.json`.

A página também diz, com todas as letras, o que **ainda não existe**: ato que adote a metodologia, norma de credenciamento de quem recebe o link do painel e política de retenção das revisões e do registro de acessos. Enquanto não houver, o painel é ferramenta interna de triagem: serve para escolher o que verificar, não como fundamento de ato nem como prova.

Os diagramas interativos repetem as ressalvas que valem para todo o painel: os pesos são escolha do projeto, sem norma que os imponha; o valor contratado é contexto e não soma pontos (desde 08/12/2026), e o nível alto exige sinais de duas das três perguntas ou uma violação objetiva (13.3); o PDF do Diário não tem valor legal, e o achado cita a edição oficial; o pacote para IA troca por pseudônimos só os nomes completos já conhecidos, e o analista confere o texto antes de enviar (16.5).

**Como as citações se mantêm certas.** Cada caixa dos diagramas interativos cita uma função, constante ou tabela, ou um trecho com começo e fim, escolhidos em `docs/fluxos/archify/ancoras.json`. O programa `tools/archify_painel.py` calcula as linhas a partir do código e só gera as páginas se o código citado for igual ao do commit fixado nos links. O teste `tests/test_archify.py` refaz a conta a cada mudança e falha se uma citação, um número de fatores ou um SHA-256 deixar de bater.


## 28. Fonte: benefícios fiscais e incentivos (SEFAZ-RJ e CODIN)

### Em palavras simples: benefícios fiscais e incentivos em uma página

Pense numa lista de moradores que têm desconto na conta de luz por um programa do governo. A lista diz quem tem o desconto, desde quando e por qual regra, mas não diz se cada um cumpriu as condições nem se algum deles tem alguma relação que mereça atenção. O LupaLegal.rio faz uma lista parecida com os incentivos fiscais das empresas do Rio de Janeiro. A pergunta é: **quais empresas receberam um incentivo fiscal, de que tipo, por qual norma e por qual processo, e o que mais aparece na ficha e no grafo dela?**

#### Por que isso importa

Um benefício fiscal pode ser normal e legítimo: a empresa investe, gera empregos e recebe um tratamento tributário especial previsto em lei. Também pode ser um ponto de partida para conferir se as contrapartidas foram cumpridas, se o processo está bem instruído e se o cruzamento com contratos, sócios ou doações eleitorais mostra alguma ligação que precisa ser explicada. O painel não decide entre uma coisa e outra. Ele junta as duas fontes públicas na ficha e no grafo e mostra onde começar a ler.

#### O que isto não é

- **Não é prova de irregularidade.** Receber benefício fiscal não é erro nem crime. A base mostra o incentivo, não a conduta.
- **Não é score.** Benefício e incentivo não têm peso, não somam pontos e não mudam a ordem da fila. Ficam como contexto (Apêndice A.3).
- **Não é a lista completa de todo benefício fiscal.** A SEFAZ-RJ publica os benefícios tributários de ICMS de caráter não geral, isto é, os que dependem de condição da empresa. Benefícios gerais, ligados ao produto, como os de cesta básica, não entram na consulta.
- **A planilha da CODIN não traz CNPJ.** A ligação com a empresa é feita com cuidado, pelo processo SEI ou pelo nome; quando não é possível ligar sem dúvida, a linha fica na base e não aparece na ficha.
- **A renúncia estimada não é dinheiro que saiu.** É uma estimativa da própria planilha, calculada na análise do pedido. Também não é valor pago nem imposto efetivamente deixado de arrecadar.

#### As palavras deste capítulo

| Palavra | O que quer dizer |
| --- | --- |
| Benefício fiscal | Redução ou eliminação de um tributo prevista em lei ou norma |
| Dossiê | Estudo de caso escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa, guardado no servidor fora do repositório | 30.8 |
| Edição (de evento) | O ano em que o contrato do evento foi assinado; a leitura por evento compara as edições | 30.7 |
| Evento (do catálogo) | Entrada confirmada por pessoa, com nome e apelidos, em que os contratos que o citam são lidos em conjunto | 30.7 |
| Incentivo fiscal | Tratamento tributário especial que pode vir com contrapartidas, como investimento e geração de empregos |
| Isenção | O tributo deixa de ser cobrado sobre aquela operação ou aquele contribuinte |
| Diferimento | O tributo é cobrado depois, em outro momento da cadeia |
| Redução de base de cálculo | O valor sobre o qual o tributo é calculado fica menor |
| Crédito presumido | Um crédito de imposto é reconhecido por uma regra, sem que tenha havido o pagamento correspondente |
| BEFIS | Consulta pública da SEFAZ-RJ com as empresas que usufruem benefícios fiscais tributários de ICMS, de caráter não geral |
| CPPDE | Comissão Permanente de Políticas para o Desenvolvimento Econômico, que delibera sobre os pedidos depois do parecer da CODIN |
| Processo SEI | Número do processo administrativo no Sistema Eletrônico de Informações; é por ele que se chega ao parecer e ao pedido |
| Renúncia estimada (5 anos) | Valor que a planilha da CODIN estima para o período de cinco anos; não é o valor efetivamente arrecadado a menos |

#### Onde isto aparece no painel

1. **Explorar → Benefícios fiscais** (`/painel/beneficios`): a base consultável. A aba **Benefícios fiscais de ICMS (SEFAZ-RJ)** mostra a situação publicada pela SEFAZ; a aba **Pedidos e decisões de incentivo (CODIN/CPPDE)** mostra as deliberações. A busca aceita empresa, CNPJ, norma ou processo. O CNPJ pode ser colado com ou sem pontos, barra e hífen (corrigido em 18/12/2026). Cada linha da CODIN informa como foi ligada à raiz do CNPJ.
2. **Ficha da empresa, etapa 03:** a seção **Benefícios fiscais e incentivos** traz duas tabelas: a situação na SEFAZ e os pedidos da CPPDE, com norma, resultado, publicação, renúncia estimada, investimento, empregos e processo. Para a SEFAZ, mostra ainda os tipos de desoneração, o início e o fim da fruição e o estabelecimento. A seção diz a data da última carga.
3. **Ficha da empresa, grafo:** cada benefício da SEFAZ vira um nó em retângulo verde no anel externo de cima. Se a CPPDE tiver decisão deferida no mesmo processo, os valores dela aparecem no título do nó. Um pedido deferido sem benefício correspondente na SEFAZ vira um nó próprio. Pedido indeferido ou baixado em diligência fica na tabela da ficha e não vira nó de incentivo.
4. **Ficha sem contrato:** uma empresa que só está nas bases de benefícios abre a ficha, marcada com **só nas bases de benefícios**. O cadastro e os sócios vêm da carga local da Receita, cuja lista de CNPJs já inclui as raízes de benefício (28.6); até essa carga, a ficha pode ter só a identidade, os benefícios, o grafo com os nós de benefício e os blocos vazios do restante. Contratos e sanções continuam os das contratadas.
5. **Fora do score:** a tela e a ficha dizem isso; nenhum peso, fator ou limiar foi alterado (Apêndice A.3).

![Lista pública da SEFAZ e da CODIN ligada à ficha da Empresa Alfa e ao nó do benefício no grafo](/assets/manual/cap28-beneficios.svg)

#### Exemplo 1: a isenção e o pedido de incentivo

*Fictício.* A Empresa Alfa aparece na consulta pública da SEFAZ com uma isenção de ICMS desde 01/01/2026, norma "Lei X", processo SEI-1/0001/2026. Na planilha da CODIN há um pedido deferido com o mesmo processo, renúncia estimada de R$ 1 milhão em cinco anos, investimento de R$ 2 milhões e 50 empregos incrementais. A ficha mostra as duas linhas e o grafo mostra um nó verde ligado à empresa. Nada disso diz que o benefício é irregular. Próximo passo: abra o processo no SEI, leia o parecer da CODIN e confira se as contrapartidas e as condições da norma estão sendo cumpridas.

#### Exemplo 2: a armadilha da renúncia estimada

*Fictício.* A Empresa Beta tem um pedido com renúncia estimada de R$ 30 milhões em cinco anos. O número impresso na planilha impressiona, mas é uma estimativa feita no pedido, não o valor que o Estado deixou de arrecadar. A empresa pode ter investido menos, gerado menos empregos ou nem ter começado a fruir. Próximo passo: confira a data de publicação, o resultado, o valor declarado na SEFAZ e as contrapartidas, antes de tratar o número como perda fiscal.

#### Exemplo 3: o homônimo

*Fictício.* Duas empresas diferentes se chamam "Comercial Alfa Ltda" e não têm CNPJ na planilha da CODIN. O painel não sabe qual delas é a dona do pedido. A linha fica gravada, mas sem ligação com a raiz; ela aparece na base da CODIN e não aparece em nenhuma das duas fichas. Próximo passo: procure o processo na base da SEFAZ e confira o CNPJ no sistema da própria CODIN antes de atribuir o pedido a uma empresa. A mesma cautela vale para nome que mudou.

#### Um roteiro em cinco passos

1. Abra **Explorar → Benefícios fiscais** e escolha a aba da SEFAZ ou da CODIN.
2. Busque o CNPJ (com ou sem pontos, barra e hífen), o nome ou o processo SEI.
3. Abra a ficha da empresa e leia **Benefícios fiscais e incentivos**, com as datas de carga e a origem da ligação.
4. Abra o processo no SEI e a norma; veja quem pediu, o que foi decidido e quais contrapartidas foram prometidas.
5. Olhe o grafo e o resto da ficha, sem concluir só pelo incentivo: confira contrato, sócio, doação ou sanção separadamente.

As seções a seguir explicam as duas fontes, a ligação com o CNPJ, os campos do banco e os limites, para quem precisa conferir os números.

### 28.1 O que cada fonte publica

| Fonte | O que traz | Como se liga à empresa | Publicação e atualização |
| --- | --- | --- | --- |
| SEFAZ-RJ — BEFIS | Estabelecimentos que usufruem benefícios fiscais tributários de ICMS, de caráter não geral; norma, tipos de desoneração, início e fim, processo, status, inscrição estadual | CNPJ do estabelecimento; raiz na ficha | Consulta pública da SEFAZ-RJ; a carga é uma fotografia do dia |
| CODIN — CPPDE | Resultados das deliberações da CPPDE: processo SEI, empresa, município, CNAE, norma, classificação, protocolo, renúncia estimada, investimento, empregos, publicação e resultado | Processo SEI igual ao da SEFAZ ou nome empresarial exato, com conferência de unicidade; último recurso, nome já confirmado na Receita | Planilha pública da CODIN; o conjunto de dados declara atualização mensal |

Endereços das fontes primárias: [consulta pública da SEFAZ-RJ](https://portal.fazenda.rj.gov.br/transparencia-da-receita-estadual/usuarios-de-beneficios-fiscais/), [consulta dos benefícios](https://befis-externo.fazenda.rj.gov.br/befis-externo/#/consulta-publica) e [planilha da CPPDE](https://www.codin.rj.gov.br/cppde). O conjunto de dados da CODIN está no [Portal de Dados Abertos do Estado](https://dadosabertos.rj.gov.br/dataset/incentivos-fiscais), com licença PDDL.

**Medição local de 14/12/2026.** A consulta da SEFAZ trouxe 2.280 registros; um não tinha CNPJ válido, e 2.265 registros ficaram após a deduplicação, de 1.706 raízes. A planilha da CODIN tinha 1.267 linhas, das quais 1.260 são dados e 7 são notas de rodapé. Na carga local de teste, 724 linhas da CODIN ficaram ligadas a uma raiz (629 pelo processo e 95 pelo nome da SEFAZ) e 536 ficaram sem ligação; a base da Receita não estava carregada nesse teste. Esses números são uma fotografia e não uma meta de cobertura.

### 28.2 Como as duas bases são ligadas

1. **Pelo CNPJ, na SEFAZ.** A consulta pública já é por CNPJ de estabelecimento. A ficha e o grafo agrupam pela raiz de oito dígitos, como no resto do painel.
2. **Pelo processo SEI, na CODIN.** O número do processo é normalizado sem pontuação; se todos os registros da SEFAZ com aquele processo forem de uma única raiz, a ligação é aceita. É o caminho mais forte.
3. **Pelo nome empresarial, na falta do processo.** O nome é comparado sem acento, pontuação nem espaço. O nome só é aceito quando leva a uma única raiz na SEFAZ.
4. **Pela base da Receita, por último.** Se o nome já foi confirmado na `empresa_cnpj_razao` (isto é, sem a origem `aproximada`), a linha da CODIN herda o CNPJ daquela raiz.
5. **Sem ligação não se inventa.** Nome que aponta para mais de uma raiz, nome que não aparece em nenhuma base ou processo ambíguo deixa a linha com `raiz` nula. Ela continua na base e não aparece em ficha nenhuma. O campo `cnpj_origem` registra qual dos caminhos foi usado.

As linhas da SEFAZ são gravadas em `beneficio_fiscal`; as da CODIN, em `beneficio_cppde`. As duas cargas marcam como `presente = 0` o que não veio na última fotografia, sem apagar: assim o histórico de uma retirada fica no banco, ainda que a tela mostre só o presente. A carga é idempotente e roda por `tools/sefaz_beneficios.py` e `tools/codin_cppde.py`; a da SEFAZ pode ser feita pelo JSON baixado ou com um navegador para passar pelo desafio do sítio. Nenhuma das duas tabelas guarda CPF ou outro dado pessoal.

### 28.3 O que fica no banco

| Tabela | Campos que a tela usa | Regra de identidade |
| --- | --- | --- |
| `beneficio_fiscal` | CNPJ, raiz, nome, inscrição estadual, processo, norma e título, tipos, datas, status, `presente` | Hash do CNPJ, processo, norma, tipos, datas e status; o outro formato de data ou título não cria uma segunda linha |
| `beneficio_cppde` | Planilha, linha, processo, empresa, CNPJ e raiz ligados, origem da ligação, município, CNAE, norma, classificação, datas, renúncia, investimento, empregos, clientes, área, resultado, `presente` | Hash da aba e de todas as células da linha; linhas iguais são deduplicadas, e o que sumiu do arquivo vira histórico |

Valores que a planilha escreve como texto, como "CRÉDITO ICMS, EM TESE, NULA", "DESISTÊNCIA" ou "NÃO INFORMADO", ficam em coluna `*_texto`; a coluna numérica correspondente fica nula. A ficha mostra o texto original, para não transformar uma resposta jurídica em zero.

### 28.4 Regras da ficha e do grafo

- **Fonte e data.** A seção da ficha diz a data da última carga de cada base. A situação da SEFAZ é uma fotografia da consulta pública; a planilha da CODIN, a última publicada.
- **Contexto, não score.** Nem o benefício nem o incentivo entram em `Empresas::PESOS`, `PESOS_CONTRATO`, fatores, perguntas ou limiares. Nenhum alerta de sanção ou de risco é criado pela simples existência do benefício.
- **Grafo.** A forma é um retângulo verde (`--beneficio`), no anel externo de cima, com o nó da empresa no centro; o limite visual é 4 benefícios e um "+N". O título do nó traz norma, fonte, tipos, período e processo; quando há decisão da CPPDE, traz também o resultado, a publicação e a renúncia estimada. A exportação em JSON/GraphML segue a mesma regra do Capítulo 18.5 e leva as listas completas.
- **Pedido indeferido.** Aparece na tabela da ficha, com o resultado original, para mostrar que houve pedido e que ele não foi deferido. Não vira nó no grafo e não é apresentado como benefício vigente.
- **Sem sessão.** A base `/painel/beneficios` e a ficha seguem o link pessoal do painel; a página pública de empresas não recebe esta seção.

### 28.5 Limites e o que conferir

- **Só benefícios de caráter não geral.** A consulta da SEFAZ exclui os benefícios gerais, ligados ao produto. A ausência de uma empresa na base não prova que ela nunca teve benefício.
- **A planilha da CODIN não tem CNPJ.** Nome homônimo, mudança de nome ou processo ambíguo podem deixar uma linha sem ligação. O painel prefere não mostrar a mostrar na empresa errada. A linha continua consultável na aba da CODIN.
- **Fotografia, não tempo real.** A tela não acompanha a fruição dia a dia. Uma decisão publicada depois da última carga, ou um benefício que saiu da consulta, pode não aparecer. Confira a data de carga e a fonte primária.
- **Histórico curto.** O banco guarda o que existia na primeira carga e o que aparecer nas próximas; não reconstrói benefícios que já tinham saído antes de a base começar. A coluna `presente` separa o que consta da última fotografia.
- **Empresa só com benefício.** A ficha abre, mas o cadastro e os sócios vêm da carga local da Receita; a lista dessa carga já inclui as raízes de benefício (28.6). Até a próxima carga, ou se a raiz ainda não foi processada, a ficha pode ter só a identidade e os benefícios. Contratos e sanções continuam restritos às contratadas; o grafo mostra a empresa, os nós de benefício e, quando houver carga, os sócios e vínculos.
- **Benefício não é irregularidade.** A conferência é documental: leia o processo no SEI, a norma, o parecer da CODIN, as contrapartidas prometidas e a situação fiscal na SEFAZ. O que a ficha entrega é o caminho e a data; a conclusão não vem do incentivo sozinho.

### 28.6 A lista de CNPJs para a carga da Receita

A base de sócios e o cadastro da Receita não cabem no servidor: a carga é feita no computador local, com os arquivos de cerca de 7 GB, e o resultado é enviado ao servidor. Desde 15/12/2026, a lista de CNPJs que essa carga local usa (`tools/doerj_vinculos.py --exportar`) soma as raízes com benefício presente na SEFAZ-RJ e as linhas ligadas da CPPDE às contratadas e aos participantes de licitação do SIGA. A próxima carga local, portanto, traz `empresa_receita`, `empresa_socio` e os vínculos também para as empresas que só apareciam nos benefícios.

A lista funciona mesmo antes de a migração 064 ser aplicada, porque a consulta confere a existência das tabelas. Ela não muda o score das contratadas: as empresas de benefício entram na base cadastral e societária e podem aparecer nas fichas e nos vínculos; a pontuação continua a das regras do Capítulo 13.

**Medição de 15/12/2026.** A lista usada na carga local tinha 21.987 CNPJs e 21.250 raízes. A união com as 1.706 raízes da SEFAZ e com as raízes ligadas da CPPDE chega a 23.889 CNPJs e 22.766 raízes, das quais 1.516 são novas. É uma conta de conjunto sobre as listas existentes; a carga em si depende do próximo processamento local e do envio ao servidor.

## 29. Alertas de contratação

### Em palavras simples: o que é a tela de Alertas de contratação

Pense num vendedor que diz a cada loja do bairro: "só eu faço isto, não precisa de concorrência". Numa loja, pode ser verdade. Se ele diz a mesma coisa para várias lojas em poucos meses, vale perguntar se era mesmo único. A tela de **Alertas de contratação** faz essa pergunta com os contratos do Estado, em duas listas. Na primeira, **Inexigibilidade em série**, estão as empresas que várias unidades contrataram sem licitação, por inexigibilidade, em até 180 dias. Pergunta: **quem foi contratado como "único" por vários órgãos em pouco tempo?** Na segunda, **Contrato fora do ramo principal**, estão as empresas com milhões em contratos de uma atividade que não é a principal delas na Receita. É como a padaria que, de repente, vende cursos: pode ter aberto uma escola, mas vale conferir. Pergunta: **o contrato combina com o que a empresa faz?**

#### Por que isso importa

Inexigibilidade é permitida quando a competição é inviável (Lei 14.133, art. 74), por exemplo para um artista consagrado ou para um serviço técnico singular. Mas serviço como curso on-line, vaga em evento ou cota de patrocínio dificilmente é singular, e vendê-lo a vários órgãos pelo mesmo caminho é o padrão que a CGE-RJ apontou em 2026. Há explicações inocentes: fabricante com exclusividade real, entidade que é a única organizadora de um evento.

#### O que a tela não é

Ela não conclui que algo é ilegal e **não entra no score** de nenhuma empresa. Não está na ficha pública nem no site público: só no painel. O que a tela mostra é um encontro de datas e valores no SIGA, o sistema de compras do Estado.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Unidades | Quantos órgãos ou unidades diferentes contrataram a empresa por inexigibilidade na janela |
| Contratos | Quantos contratos há na janela |
| Valor na janela | A soma desses contratos. É o valor contratado, não o pago |
| Período | Da primeira à última data de contratação da janela |
| Reforços | Sinais de contexto, sem peso: CNAE de eventos (82.30), objeto de curso ou vaga, objeto de evento ou patrocínio, sede fora do RJ, capital abaixo de 5% do maior contrato |
| Apurações no Diário | Quantas matérias de tomada de contas do Diário citam o CNPJ da empresa |

#### Como a tela está organizada

1. **Abertura.** O título único e o aviso de que é indício para verificação, não prova, com links para as duas seções.
2. **Inexigibilidade em série.** O texto da regra e uma tabela: cada linha é uma empresa, com o nome (que abre a ficha), as unidades, os contratos, o valor, o período, os reforços e as apurações. Vem ordenada pelo valor da janela.
3. **Contrato fora do ramo principal.** O texto da regra e uma tabela: empresa, categoria do objeto, valor, contratos, modalidades, CNAE principal e o CNAE secundário que cobre a atividade. Vem ordenada pelo valor.

![Duas unidades contratam a mesma empresa por inexigibilidade em menos de 180 dias, somando mais de R$ 5 milhões](/assets/manual/cap29-inexigibilidade-serie.svg)

#### Exemplo

*Os nomes e valores abaixo são fictícios, só para ilustrar.* A Empresa Alfa vende vagas em cursos. A Unidade X a contratou em 09/12/2025 por R$ 3 milhões e a Unidade Y, em 24/02/2026, por R$ 3 milhões. São duas unidades, 77 dias e R$ 6 milhões: a Alfa entra na tela, com o reforço "objeto de curso ou vaga". **Próximo passo:** abra os dois processos, compare o preço por vaga e leia a justificativa de inviabilidade de competição. Se a Alfa fosse uma concessionária de energia, ficaria de fora: nessa atividade, inexigibilidade em vários órgãos é rotina.

#### Um roteiro em 4 passos

1. Abra **Inexigibilidade em série** e leia o texto da regra.
2. Escolha uma empresa pela ordem da tabela e abra a ficha pelo nome.
3. Na ficha, confira as unidades e os contratos antes da tabela de unidades.
4. Peça os processos e confira a justificativa; o painel não prova nada.
5. Na segunda seção, confira na Receita se a atividade secundária é antiga ou entrou perto do contrato; a ficha mostra o mesmo bloco, depois do alerta de série.

As seções a seguir dão a regra exata, para quem precisa conferir os números.

### 29.1 A regra

A página (`/painel/inexigibilidade-em-serie`) e o alerta da ficha usam a mesma regra (`Empresas::serieInexigibilidade`, tipologia T24 do catálogo): para cada contrato por inexigibilidade do SIGA como início, a janela vai até 180 dias depois, inclusive. Vale a janela com mais unidades distintas; em empate, a de maior valor. É série com **2 unidades ou mais e R$ 5 milhões ou mais** na janela. Ficam de fora o ente público (natureza 1xxx), a empresa pública e a de economia mista (2011, 2038) e as atividades em que isso é rotina: CNAE de energia, água, esgoto, resíduos, correios, telecomunicações, bancos, seguros e administração pública (divisões 35, 36, 37, 38, 53, 61, 64, 65, 66 e 84). Contratos cancelados ou rejeitados não contam.

### 29.2 Reforços e limites

Os reforços são rótulos de contexto (`Empresas::reforcosInexigibilidade`) e não mudam nada na lista; desde 15/12/2026 há também "ramo do contrato só em CNAE secundário" (29.3). O objeto vem do SIGA, que o escreve de forma resumida: o texto do despacho no Diário traz a quantidade de vagas e o preço por unidade, que o painel não lê. A lista é calculada numa consulta ao SIGA com a Receita, guardada em cache até mudar a versão do score. Falsos positivos conhecidos: software de fabricante com exclusividade real, entidade que é a única organizadora do evento e hospital ou clínica credenciada. Medição e validação do caso: `docs/indicios/casos/empresa_a.md`.

### 29.3 Contrato fora do ramo principal

**O que é.** Alerta de contexto (RF-INX-4, tipologia T04 do catálogo), fora do score, só no painel. Para sociedade empresária (natureza jurídica 2xxx), os contratos do SIGA desde 01/01/2021 são classificados por padrões de texto do objeto em 9 categorias: castração e veterinária, curso e capacitação, evento, vigilância, refeição preparada, limpeza e conservação, obra e reforma, locação de veículos e software. Valem a primeira categoria que casa e as exclusões (por exemplo, curso com equipamento ou software, limpeza de estradas, vale-refeição, "mão de obra", "eventos climáticos", desassoreamento e drenagem, que não são evento: `regras-fp-22`).

**A regra.** Para cada categoria, soma-se o valor. Com **R$ 1 milhão ou mais**, olha-se o CNAE principal: se a divisão (os dois primeiros dígitos) é compatível com a categoria, não há alerta. Se não é, mas **um CNAE secundário** é, o alerta mostra categoria, valor, contratos, o CNAE principal e o secundário que cobre. Se nenhum CNAE cobre, o caso fica de fora: é outro sinal, ainda com muito ruído (medição de 15/12/2026: 29 pares, quase todos erro do padrão de obra, contra 102 do sinal escolhido). Os CNAEs de todos os estabelecimentos vêm dos `Estabelecimentos*.zip` da Receita (tabela `empresa_cnae`, migração 065).

**Limites.** A categoria sai de texto do objeto e pode errar. Ter uma atividade secundária é legal e comum. Validação fraca: três casos, dois da mesma auditoria. Falta datar a entrada do CNAE secundário: se entrou pouco antes do contrato, é adaptação ao edital. Detalhe da medição em `docs/indicios/casos/imprensa-2026-12.md`.

### 29.4 Preço por unidade

**O que é.** Alerta de contexto (RF-PU-1 a RF-PU-6, tipologia T25 do catálogo), fora do score, só no painel. Compara o preço de cada vaga, inscrição, licença e similares nas compras do Estado. A fonte principal são os itens dos contratos do SIGA (quantidade e valor unitário do próprio contrato, com o código do item do catálogo); o que não está lá vem do texto do despacho de dispensa ou inexigibilidade e do extrato do contrato no Diário, e o mesmo contrato conta uma vez, pela primeira fonte que o tiver. O que não é unidade comprada (horas, vagas de garagem, vagas de concurso) e o que for ambíguo ficam de fora.

**A regra.** Há quatro listas. **Salto de preço do mesmo fornecedor:** compra de R$ 1 milhão ou mais com preço por unidade 2 vezes ou mais o menor preço anterior da mesma empresa, no mesmo item (ou na mesma unidade, no Diário), em até 365 dias. **Mesmo preço em fornecedores diferentes:** duas ou mais empresas com o mesmo preço por unidade, ao centavo, em compras de 100 unidades ou mais. **Acima da mediana do Estado:** item do catálogo com 5 ou mais compras no ano, preço 3 vezes ou mais a mediana e excesso de R$ 1 milhão ou mais, só de item com quantidade maior que 1 (quantidade 1 é serviço ou obra global, e o preço "por unidade" não se compara com a mediana do código; um bem único caro de verdade também sai) (fora o que parece caixa contra unidade). **Maiores preços por unidade:** os 30 maiores por unidade no Diário, com a mediana como referência. A ficha da empresa mostra a tabela das compras com a fonte de cada uma e o aviso de salto.

**Limites.** Indício, não acusação: o preço sai de padrões de texto e de itens de catálogo, e objetos diferentes (curso presencial, pacote, ferramenta) custam diferente. Despacho com quebra de página no meio do objeto não é lido.

## 30. Leitura de casos

### Em palavras simples: o que é a leitura de casos

Pense num médico que, na triagem, não se assusta com uma febre isolada: muita gente tem febre. Ele se preocupa quando aparecem, juntos e em pouco tempo, sinais **raros** de naturezas diferentes: febre, uma mancha na pele e um exame alterado. A **leitura de casos** faz isso com um fornecedor do Estado: junta os sinais que o painel já calcula, mede **quão raro** cada um é entre os fornecedores e só chama atenção quando sinais raros de três naturezas diferentes aparecem em até dois anos. **O que o sistema responde não é "houve irregularidade", e sim: que documento pedir, e por quê?**

#### Por que isso importa

Cada sinal sozinho tem explicação inocente: uma empresa pode ter mais de uma atividade, um curso pode custar mais porque tem mais horas, um sócio pode entrar por sucessão familiar. O que muda a conversa é a convergência: o caso da Empresa A tinha, em dezembro de 2025, o contrato fora do ramo; em fevereiro de 2026, a série de inexigibilidades e o salto de preço. Cada sinal estava nos dados e nenhum alarmava; os três juntos apontam o processo que vale a pena abrir. A tela não diz qual explicação é a verdadeira; mostra onde começar a procurar.

#### O que a tela não é

Não é acusação, não entra no score e não fica na ficha pública: só no painel. O sistema afirma o fato (com número, data e fonte) e o quanto ele é raro; não afirma irregularidade. Não lê os autos do SEI, a execução do contrato nem pagamentos, que não são públicos em lote: por isso o resultado é o pedido de documentos (a minuta de LAI já traz a lista).

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Achado | Um fato do fornecedor com quatro partes: o fato (com fonte), a raridade, as explicações legítimas com o documento que decide, e a família |
| Raridade | "N de M fornecedores (X%)": quantos fornecedores privados com contrato no SIGA desde 2019 têm o mesmo achado. Exemplo: 16 de 8.327 é 0,2% |
| Família | A natureza do sinal: preço, modalidade, cadastro, rede, tempo ou contradição. Dois sinais de preço continuam sendo uma família só |
| Anotação | Achado comum (mais de 10% dos fornecedores) ou coincidência isolada de datas. Fica recolhido e não conta |
| Pista | Achado raro (10% ou menos). Conta uma família |
| Padrão | Pistas de três ou mais famílias no mesmo fornecedor, dentro de 24 meses. Entra na lista de casos e gera o pedido de documentos |
| Padrão desde | A primeira data em que três famílias tinham pista dentro de 24 meses |
| Padrão vigente e padrão encerrado | Vigente: as três famílias ainda valem hoje. Encerrado: convergiram no passado e já não valem; ficam na lista só para consulta, com as datas "de" e "até" |

#### Como a tela está organizada

1. **Leitura do caso**, no início da etapa 07 da ficha da empresa: o grau do caso, as famílias com pista, o "padrão desde", as pistas (cada uma com o fato e o link, a raridade, as explicações legítimas com o documento que decide, a família e o grau), as anotações recolhidas e os **documentos a pedir**.
2. **Padrão vigente** e **Padrão encerrado**, no topo da página Alertas de contratação, em duas tabelas: empresa, famílias e "padrão desde" (no encerrado, "padrão de" e "até"), do mais recente para o mais antigo.
3. **Relatórios**: a lista dos relatórios semanais e mensais e cada um por extenso, com o JSON.

![Três pistas de famílias diferentes em menos de 24 meses viram um padrão; o resultado é a lista de documentos a pedir](/assets/manual/cap30-leitura-de-caso.svg)

#### Exemplo: a armadilha do sinal que parece raro

*Os nomes e valores abaixo são fictícios, só para ilustrar.* A Empresa Beta tem um sócio que entrou 20 dias antes de um contrato de R$ 3 milhões. Parece coincidência grave, mas 111 dos fornecedores têm algo parecido: é uma **anotação**, não conta, por mais tentadora que seja. Já a Empresa Alfa tem três pistas raras (0,5%, 0,2% e 0,2% dos fornecedores) de cadastro, modalidade e preço em três meses: é um **padrão**. Próximo passo: abrir a ficha da Alfa, ler o documento que decide cada pista (Termo de Referência, justificativa de inexigibilidade, pesquisa de preços) e pedi-los pela minuta de LAI.

#### Um roteiro em 4 passos

1. Abra **Alertas de contratação** e veja os casos em **Padrão vigente**, do mais recente para o mais antigo (o **Padrão encerrado** é só consulta).
2. Abra a ficha e leia a **Leitura do caso**: para cada pista, o fato, a raridade e a explicação inocente mais provável.
3. Confira os **documentos a pedir** e a minuta de LAI na mesma etapa.
4. No mês seguinte, olhe o **Relatório** mensal: ele diz se os padrões viraram apuração pública e com quantos dias de antecedência.

As seções a seguir dão as regras exatas, para quem precisa conferir os números.

### 30.1 O método

Na mesa documental local, as etiquetas e a orientação apenas reorganizam os campos disponíveis. **Próximo passo** mostra o documento a conferir, onde consultar e uma possível explicação. A lateral lista links existentes e documentos a pedir. Os atalhos levam à seção com foco visível; a minuta só é oferecida se a seção correspondente for emitida. Anotações citadas pelo resumo ou pelas alternativas da IA abrem automaticamente para permitir a conferência. Não cria dados, fontes, fatores, graus ou revisão humana. Fatos e fontes continuam acessíveis pela ficha. O ícone de informação abre a fundamentação original; a frequência no recorte não é irregularidade.


Especificado em `docs/indicios/metodo.md` e executado por `app/Leitura.php` (RF-MET-1 a RF-MET-6, AD-MET-1). A classe não recalcula sinais: lê os fatores de `Empresas::riscos`, os alertas de contexto (série de inexigibilidade, emergência repetida na mesma unidade, fora do ramo, preço por unidade) e quatro contradições novas, e os traduz em achados. A família de cada achado está em `Leitura::FAMILIAS`, e um teste confere que todo fator do score e todo alerta tem família. Fator de peso zero (contexto) e "sócio perto de contrato" são anotação por natureza. O vocabulário dos textos gerados é varrido por teste: o sistema não escreve "fraude", "superfaturamento", "direcionamento", "desvio", "propina", "conluio" nem "esquema".

### 30.2 Raridade, grau e padrão

**Vigente x encerrado (medido em 16/12/2026: dos 68 padrões, 38 valem hoje e 30 convergiram no passado).** O caso guarda `padrao_desde` e `padrao_ate` (migração 070); `padrao_ate` vazio é padrão vigente (três ou mais famílias valendo hoje); preenchido é a última data em que valiam. A fila de prioridade do TCE-RJ, o lote da IA e a contagem de "viraram padrão" do relatório semanal usam só o vigente.

A taxa de base é calculada numa passada sobre todos os fornecedores privados (natureza jurídica 2xxx, e desde 16/12/2026 também fundação privada 3069 e associação privada 3999, para as quais não valem capital irrisório, porte declarado contra contratado e sócio perto do contrato, nem fora do ramo e fornecedor heterogêneo quando o CNAE é da divisão 94) com contrato no SIGA desde 2019, e guardada em cache pela versão das regras (hash do código de leitura, do catálogo e do score). **Pista:** raridade de 10% ou menos e achado que não é anotação por natureza. **Padrão:** pistas de 3 ou mais famílias, cada uma valendo da data em que o fato passou a valer (`desde`: data do contrato ou do despacho) até 24 meses depois da última evidência que o sustenta (`ate`: último contrato ou despacho; fator sem data na fonte vale até hoje e usa a primeira observação no histórico como `desde`, e a ficha avisa isso). Cada achado vale da data do próprio fato até 24 meses depois da última evidência (concentração vale no ano citado, a sanção enquanto vigente, a abertura recente até o primeiro contrato); só o vínculo estrutural sem data na fonte (sócio em comum, servidor, sucessão) vale como atual. Ficam fora do universo e dos achados o ente público e estatal (natureza 1xxx, 2011, 2038) e o serviço regulado (CNAE principal 35, 36, 37, 38, 53, 61, 64, 65, 66, 84), a mesma regra da inexigibilidade em série. Não foram medidas taxas em produção na data deste texto: elas saem da primeira execução e aparecem no relatório mensal.

### 30.3 Contradições novas

**Porte contra valor contratado:** ME ou EPP com mais do que o teto de R$ 4,8 milhões contratados num ano (o valor do SIGA não é faturamento; contrato plurianual aparece inteiro no ano). **SIGA contra PNCP:** valor original do SIGA (soma de quantidade vezes valor unitário dos itens) contra o valor inicial do contrato no PNCP, no mesmo processo e raiz; diverge com diferença de mais de 1% e de R$ 10 mil, desde que nenhum dos valores seja zero e a razão entre eles não fique a menos de 2% de um inteiro de 2 a 60 (é o valor mensal contra o global, e não divergência) (desde 17/12/2026, `regras-fp-22`, só é divergência quando nenhum valor do SIGA bate com o PNCP: nem a soma dos itens, nem o valor total do contrato no SIGA, e também não há extrato do Diário da mesma raiz e processo cujo valor bata com o PNCP; o texto do achado cita os dois valores do SIGA; explicação legítima: o SIGA registrar o valor estimado e o PNCP o contratado, com o desconto da disputa). **Diário contra SIGA:** o primeiro valor em reais do extrato contra o valor original do SIGA, mesma regra. Casamento ambíguo (mais de um contrato no mesmo processo e raiz) fica de fora. **Sócio perto do contrato:** sócio que entra a 30 dias ou menos de um contrato de R$ 1 milhão ou mais, fora da data de abertura; sempre anotação, e o texto não traz o nome da pessoa.

### 30.4 Histórico e relatórios

O executor `tools/leitura_casos.php` grava, por fornecedor e achado, a primeira e a última vez em que apareceu (tabelas `achado_historico` e `caso_historico`, migração 067). `--reconstruir` preenche o passado pela data dos fatos, uma vez, marcado como reconstruído; os rótulos de casos com apuração pública conhecida estão em `docs/indicios/casos/rotulos.json`. O relatório semanal traz os padrões novos, os que ganharam família e os achados novos dos padrões antigos; o mensal, os padrões que viraram apuração (com a antecedência em dias), as apurações sem padrão anterior, os padrões marcados como falso positivo no painel e a variação das taxas de base. Relatório que falha não apaga o anterior: a falha fica registrada e aparece no seguinte. A antecedência medida só sobre casos que o método conhecia ao desenhar as regras é o melhor cenário, não uma taxa de acerto.

### 30.5 IA redatora e contraditora

Na ficha, quando existe, a **Leitura do caso** mostra também um **Resumo** de três a seis frases e **Outras explicações possíveis**, ambos marcados como gerados por IA. O resumo diz "gerado por IA, conferido automaticamente" e cada frase traz os ids dos achados de onde veio (A1, A2...), ligados ao achado da lista logo abaixo; as outras explicações são sugestões da IA "contraditora", não verificadas, cada uma com o documento que decidiria entre a explicação inocente e o problema. Nada disso é gerado na hora em que a página abre: o cron roda `tools/leitura_ia.py` uma vez por semana (segunda-feira, depois da leitura diária), só para os padrões novos ou cujos achados mudaram, com modelo `claude-opus-5-5`, no máximo 60 chamadas por execução e chave fora do git (RF-MET-7, AD-MET-2; a tabela é `ia_leitura`, migração 068). Antes de publicar, travas automáticas descartam a frase sem achado citado, com número que não está nos achados citados ou com palavra proibida (fraude, desvio, esquema etc.); se sobrar menos da metade das frases, o resumo inteiro não aparece. O texto só aparece se os achados de hoje são os mesmos que a IA leu (a "assinatura" bate); se mudaram, o resumo some até o cron gerar de novo. As travas conferem número e vocabulário, não o sentido: por isso o **relatório semanal** traz a seção "IA redatora e contraditora" com a contagem por status, os tokens e uma amostra de três resumos sorteados para revisão humana, cada frase com o achado citado. A IA recebe só os achados (sem nome de pessoa física) e afirma o fato e a raridade, nunca irregularidade; achado de grau anotação só é citado com a ressalva de que, sozinho, não é indício.

### 30.6 Leitura por órgão

#### Em palavras simples: a leitura do órgão

Pense num bairro em vez de uma casa. A leitura do caso olha cada fornecedor, como o médico olha um paciente. A leitura do órgão olha **o conjunto dos contratos de uma unidade do Estado**, como o inspetor olha o quarteirão: uma loja que só vende para três fregueses pode ser normal; o quarteirão inteiro assim, comprando quase tudo sem concorrência, de fornecedores que já chamaram atenção, e comprando o que não é da sua atividade, é outra conversa. **O sistema continua não dizendo "houve irregularidade": diz que documento pedir ao órgão, e por quê.**

*Os nomes e números abaixo são fictícios.* A Unidade Ômega tem R$ 40 milhões em contratos com fornecedores privados nos últimos 24 meses: os 4 maiores fornecedores recebem 94% do valor, 85% foi dispensa ou inexigibilidade e 90% é curso e capacitação, categoria que no Estado inteiro é 3% do gasto. São três famílias com pista, ou seja, um **padrão do órgão**. Cada fornecedor isolado poderia ter a sua explicação; o órgão explica o resto.

![Três das quatro famílias com pista na janela de 24 meses viram um padrão do órgão; o resultado é a lista de documentos a pedir](/assets/manual/cap30-leitura-de-orgao.svg)

| Palavra | O que quer dizer |
| --- | --- |
| Unidade | A sigla antes do " - " no campo unidade do SIGA (SEGOV, SERGB, DRM...) |
| Universo | Unidades com R$ 10 milhões ou mais em contratos com fornecedor privado nos últimos 24 meses |
| Concentração | Parte do valor que vai para os 4 maiores fornecedores da unidade |
| Modalidade | Parte do valor em dispensa e inexigibilidade, e fornecedores com 3 ou mais inexigibilidades em 365 dias na unidade |
| Fornecedores | Parte do valor contratado com fornecedores que a leitura por empresa já classifica como padrão |
| Finalidade | Categoria de objeto (curso, evento, obra...) que pesa na unidade 10 vezes ou mais o que pesa no Estado e soma 20% ou mais do gasto da unidade |
| Corte | O valor a partir do qual a unidade está entre as 10% mais altas; é recalculado a cada execução e gravado |

**Roteiro em 4 passos.** (1) Em **Alertas de contratação**, abra **Órgãos com padrão**. (2) Na página do órgão, leia a **Leitura do órgão**: para cada pista, o fato com o número, a raridade ("N de M unidades"), a explicação inocente mais provável e o documento que decide. (3) Confira os fornecedores da unidade em padrão, com o link da ficha de cada um. (4) Use a **minuta de LAI do órgão** para pedir os documentos, e olhe o relatório do mês para ver se o órgão virou apuração pública.

**Regras exatas (RF-ORG-1 a RF-ORG-5, AD-ORG-1; `docs/indicios/metodo.md`, seção 8; `Leitura::orgaoAvaliar`).** Só entram contratos do SIGA com fornecedor privado, a mesma regra da leitura por empresa (fora o ente público, o estatal e o serviço regulado), na janela de 24 meses móveis até a data do cálculo. Uma unidade é **pista** em concentração, contratação direta e fornecedores em padrão quando o sinal dela está entre os 10% mais altos do universo (o corte é o valor da unidade na posição de 10% do universo, arredondado para cima; quem tem zero nunca é pista); na série de inexigibilidade, quando há fornecedor com 3 ou mais contratos em 365 dias e o número está entre os 10% mais altos; finalidade é pista quando a regra própria vale. As famílias são concentração, modalidade (contratação direta ou série), fornecedores e finalidade, e **padrão são pistas de 3 ou mais famílias**. A raridade é mostrada como "N de M unidades (X%)": quantas unidades do universo têm pista naquele sinal. O fornecedor em padrão vale pela data em que o caso dele virou padrão (`caso_historico`). Cada achado traz o roteiro do método (central de compras ou órgão-meio; unidade pequena com um único serviço essencial; programa de governo com fornecedor definido em lei ou convênio; documentos: plano anual de contratações, regimento e finalidade legal, ato de delegação da compra e processos SEI dos maiores contratos), e o vocabulário proibido do método é varrido por teste.

**Histórico e relatórios.** A tabela `orgao_historico` (migração 069) guarda, por unidade, o grau, as famílias com pista, a data em que virou padrão, a primeira data de cada família, a versão das regras e os cortes medidos na última execução. A reconstrução (`tools/leitura_casos.php --reconstruir`, que faz empresa e depois órgão) avalia a janela no fim de cada trimestre desde março de 2021, com os fornecedores que já eram padrão naquela data; o "padrão desde" da unidade é o primeiro trimestre em padrão, e depois disso o cron diário (`--diario`) atualiza a última data sem mudar a primeira. A leitura por órgão roda em processo próprio, depois da leitura por empresa, por causa do limite de 120 segundos de CPU; a fonte (uma leitura do `siga_contrato`) fica em cache e é aquecida por `tools/aquecer_alertas.php orgaos`. O relatório semanal ganhou a seção **Órgãos** (quem virou padrão na semana, quem ganhou uma família e a medida da execução: universo, cortes e quantos em padrão); o mensal, a seção **Órgãos: apurações contra a data do padrão**, com as tomadas de contas especiais e instaurações publicadas no Diário. **Limitação:** o vínculo da apuração com a unidade é o nome do órgão que publicou a matéria, casado com a sigla do SIGA pelo nome por extenso, e pode não ser a unidade apurada; sindicâncias e decisões do TCE-RJ não têm vínculo por unidade nos dados e ficam de fora. Medida em produção: ainda não feita na data deste texto; a primeira execução registra o número de órgãos em padrão e os cortes no relatório semanal, e a medida de 15/12/2026 (85 unidades; SERGB e DRM com as quatro famílias) está em `metodo.md`.

### 30.7 Leitura por evento

#### Em palavras simples: a leitura do evento

Pense numa feira do bairro que acontece todo ano. Num ano, uma barraca compra o espaço; no ano seguinte, oito barracas compram o mesmo espaço, do mesmo vendedor, sem concorrência, e o metro quadrado custa o dobro. A leitura da empresa olha só o vendedor e a leitura do órgão olha só uma barraca: nenhuma das duas vê a feira inteira. A **leitura do evento** junta todos os contratos que citam o mesmo evento e compara **ano a ano**, como quem folheia o álbum da feira.

Um detalhe importante: **quem diz qual é o evento é uma pessoa**. O sistema só propõe nomes (os "candidatos", no relatório semanal); o catálogo de eventos é confirmado à mão, porque agrupar errado, por exemplo juntar dois festivais diferentes, criaria um achado falso.

*Os nomes e números abaixo são fictícios.* Na edição de 2025 do Evento Aurora, oito unidades do Estado compraram espaço, todas por inexigibilidade, a R$ 2.000 por m², contra R$ 1.000 em 2024, e o fornecedor mudou. Quatro famílias com pista na mesma edição são um **padrão do evento**; o resultado não é uma conclusão, é a lista de documentos a pedir: a carta de exclusividade de cada fornecedor, a tabela de preços do organizador para expositores privados e o ato que coordenou a presença conjunta.

![Cinco sinais numa edição de um evento do catálogo; pistas de três famílias viram um padrão e geram a lista de documentos a pedir](/assets/manual/cap30-leitura-de-evento.svg)

| Palavra | O que quer dizer |
| --- | --- |
| Evento | Uma entrada do catálogo (`app/dados/eventos.json`), confirmada por pessoa, com nome, apelidos, organizador (só com fonte), quem confirmou e quando |
| Apelido | Um nome pelo qual o evento aparece no objeto do contrato. Casa por palavra inteira, sem acento e sem diferença de maiúscula: "RIW" casa "espaço na RIW" e não casa "triwall" |
| Edição | O ano em que o contrato foi assinado (ano da contratação). A página mostra as datas |
| Compra dispersa | Quantas unidades compraram o mesmo evento na mesma edição |
| Modalidade | Parte do valor da edição em dispensa ou inexigibilidade |
| Preço | Preço unitário (por m², cota ou inscrição), só quando o objeto do contrato traz a quantidade. O sistema nunca deduz a área a partir do preço |
| Fornecedores | Parte do valor da edição paga a fornecedores que a leitura por empresa já classifica como padrão |
| Exclusividade | Mais de um fornecedor vendendo espaço ou cota na mesma edição, ou troca de fornecedor entre edições seguidas |
| Padrão vigente e encerrado | Vigente: a edição mais recente tem pistas de três famílias. Encerrado: uma edição anterior teve, e a mais recente já não repete |

**Roteiro em 4 passos.** (1) Em **Alertas de contratação**, abra **Eventos**: vigentes, encerrados e o catálogo. (2) Na página do evento, leia cada edição: a tabela de contratos (unidade, fornecedor, data, modalidade, valor, quantidade e preço unitário) e os achados com o fato, a raridade, a explicação inocente mais provável e o documento que decide. (3) Confira os **documentos a pedir** e a minuta de LAI de cada unidade. (4) Na ficha da empresa e na página do órgão, a seção **Contratos em eventos do catálogo** leva de volta ao evento.

**Regras exatas (RF-EVT-1 a RF-EVT-6, AD-EVT-1; `docs/indicios/leitura-por-evento.md`; `app/Eventos.php`).** O contrato entra quando o objeto normalizado (minúsculas, sem acento, "x + y" vira "xy", o resto vira espaço) contém um apelido como palavra inteira; contratos cancelados ficam fora; ente público e estatal aparecem na tabela, mas não entram nos sinais (mesma regra de universo da leitura por órgão). O corte das 10% de edições mais altas, para compra dispersa, modalidade e fornecedores, só vale quando o catálogo tem 30 edições ou mais com fornecedor privado; abaixo disso (6 edições no catálogo em 17/12/2026, do Rio Innovation Week) todo achado é **anotação**, e a página diz o porquê, com o número. Preço: pista com variação de 50% ou mais do preço unitário entre edições seguidas, ou diferença de 20% ou mais entre unidades na mesma edição. Exclusividade: pista com mais de um fornecedor na edição ou nenhum fornecedor em comum com a edição anterior. Padrão: pistas de três ou mais famílias na mesma edição. Não há histórico por evento nesta versão (RF-EVT-7): o relatório semanal lista os eventos em padrão no dia.

**Candidatos a evento (RF-EVT-5).** O relatório semanal traz o par de palavras que aparece em 40 contratos ou menos no SIGA inteiro, em contratos de evento ou patrocínio de duas ou mais unidades nos últimos 18 meses, fora do vocabulário genérico de contrato (`app/dados/eventos-vocabulario.txt`: "sob demanda", "registro de preços", "pregão eletrônico"...). Nada é gravado: quem confirma acrescenta o evento ao catálogo num commit; quem descarta acrescenta o termo ao vocabulário.

### 30.8 Dossiês

Os **dossiês** (`/painel/dossies` e `/painel/dossies/{slug}`) são estudos de caso escritos com IA a partir dos dados do Lupa e **ainda não revisados por pessoa**, guardados no servidor **fora do repositório público** (diretório configurado em `dossies_dir`; um arquivo `.md` por dossiê). Podem conter erro: o topo de cada página diz isso e mostra a data dos dados em que o texto se apoia (a linha "Dados de produção ... em dd/mm/aaaa" do próprio dossiê, ou, sem ela, a data do arquivo). Os trechos "raiz NNNNNNNN" viram link para a ficha da empresa, e os links do texto para órgão e evento levam às páginas do painel. Na lista, a coluna Revisão traz a etiqueta "não revisado" até alguém revisar o texto; quem revisa põe na primeira linha do arquivo o comentário `<!-- revisado em dd/mm/aaaa -->`, e a coluna passa a mostrar essa data. Sem diretório ou sem arquivos, a página diz que não há dossiê, sem erro.

## 31. Caminhos de verificação: o que conferir depois de um benefício

### Em palavras simples: o que conferir depois de um benefício

Pense num mapa de trilhas. Ele não diz para onde você deve ir nem o que vai encontrar; mostra caminhos possíveis, onde estão as placas e o que cada trecho deixa de fora. O painel faz algo parecido com os benefícios fiscais: em vez de dizer que uma empresa fez algo errado, ele oferece perguntas para conferir, com links para as fontes e com o limite de cada leitura. A pergunta que a biblioteca responde é: **o que comparar e onde olhar depois de encontrar um benefício fiscal?**

#### Por que isso importa

Um benefício fiscal pode ser normal e legítimo: a empresa investe, gera empregos e recebe um tratamento tributário previsto em lei. Também pode ser um ponto de partida para conferir se as contrapartidas foram cumpridas, se o processo está bem instruído e se o cruzamento com contratos, sanções, sócios ou licitações mostra alguma ligação que precisa ser explicada. Explicações inocentes existem: um contrato pode ter sido publicado no período sem relação com o benefício, um endereço em comum pode ser de uma contabilidade, uma sanção de outro ente pode não alcançar o Estado. O painel não diz qual das leituras é a verdadeira. Mostra onde começar a procurar.

#### O que esta biblioteca não é

- **Não é uma acusação.** Chamar uma empresa de beneficiária não afirma nada sobre a conduta dela. Os caminhos são perguntas de conferência, não conclusões.
- **Não é score.** Nenhum cartão tem peso, nível ou fator de pontuação. A ficha pública `/empresas/...` continua como antes.
- **Não é uma base nova.** Os caminhos usam o que o painel já tem: SEFAZ-RJ/BEFIS, CPPDE/CODIN, Diário Oficial, SIGA, Receita Federal, TCE-RJ, sanções e vínculos. O que a base não informa fica escrito no cartão.
- **Não é uma lista de suspeitos.** Um cartão pode aparecer por uma coincidência de datas, de endereço ou de sócio. O texto sempre diz o que aquilo não prova e o que conferir.
- **Não confundir com as "Pistas de CNPJ pelo processo".** Aquelas são da ficha pública e comparam fornecedores no mesmo processo do SIGA. Estes caminhos são de conferência de benefícios, feitos para o painel.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Caminho de verificação | Uma pergunta de conferência ligada a um benefício, com o que comparar, o que isso não prova, a fonte e onde continuar |
| Biblioteca de caminhos | A página `/painel/caminhos`, que reúne as dez trilhas e explica como usá-las |
| Trilha | Uma das perguntas catalogadas; a mesma trilha pode gerar um cartão na ficha de uma empresa ou de um contrato |
| Por que aparece | O fato do registro que acionou o cartão, como o contrato com data compatível ou a outra raiz com benefício |
| Pergunta | O rótulo usado nos cartões gerais da base de benefícios, que não são de uma empresa específica |
| O que conferir | Os passos práticos para comparar datas, fontes e documentos |
| O que isso não prova | O limite da leitura; por que a coincidência não fecha a questão |
| Fontes | As bases usadas e a data da carga indicada na ficha |
| Onde continuar | Os links para a ficha, a fonte ou a trilha completa |
| Deu retorno? | O formulário opcional do cartão com três respostas: Ajudou, Não se aplica ou Já sabia |
| Retorno estruturado | A escolha fechada gravada sem texto livre; não guarda nome de pessoa nem CPF |
| Uso restrito | Marca de uma trilha que só pode ser seguida na área interna, como a de servidores e doações e a de doação a eleito antes do benefício |

#### Como a biblioteca está organizada

1. **Cabeçalho e aviso.** "Caminhos de verificação" informa que benefício fiscal é contexto, não conclusão, e que nada ali altera o score.
2. **Como usar.** Três orientações: não é conclusão; a data importa; a fonte importa. Há o link **Abrir a base de benefícios fiscais**.
3. **Biblioteca.** Dez trilhas em lista expansível, uma por pergunta: o título e a pergunta ficam visíveis e o resumo, o que conferir, o que isso não prova, as fontes e o link abrem ao clicar. Cada trilha tem o formulário **Deu retorno?**.
4. **Lista nas fichas.** Nas fichas da empresa e do contrato e na base de benefícios, as trilhas aplicáveis aparecem em uma lista expansível; sem JavaScript, todas as linhas começam abertas.
5. **Roteiro copiável.** A lista traz **Copiar roteiro de verificação**, com as trilhas aplicáveis em texto puro.
6. **Retornos.** Os retornos são lidos na área interna, na página `/interno/?p=retornos-caminhos`, intitulada **Retornos dos caminhos**.

![Caminhos de verificação: o benefício leva a perguntas, não a uma conclusão](/assets/manual/cap31-caminhos.svg)

#### Exemplo 1: benefício e contrato no mesmo ano

*Fictício.* A Empresa Alfa aparece na consulta da SEFAZ com uma isenção de ICMS de janeiro a dezembro de 2025 e tem um contrato publicado em junho de 2025. A ficha mostra o cartão **Benefício e contrato no mesmo período** e liga para as datas do contrato e do benefício. O cartão não prova que o contrato tenha relação com o benefício: a empresa pode ter vencido uma licitação comum. Próximo passo: abra o processo no SEI, leia o objeto, a justificativa e as contrapartidas e compare com a norma do benefício.

#### Exemplo 2: a armadilha do endereço em comum

*Fictício.* A Empresa Beta tem um benefício e compartilha o endereço cadastral com outra raiz que também tem benefício. O cartão **Outra raiz do grupo com benefício** aparece. O endereço pode ser de uma contabilidade ou de um escritório que abriga várias empresas, sem qualquer controle comum. Próximo passo: abra o vínculo, veja o detalhe na área restrita e confira os sócios e os documentos antes de falar em grupo econômico.

#### Exemplo 3: nenhum cartão não é um atestado

*Fictício.* A Empresa Gama tem benefício, mas nenhum contrato no Diário ou no SIGA. O cartão de contrato não aparece. Isso não quer dizer que ela nunca contratou: o painel não lê contratos de municípios, da União ou do Estado fora do acervo. Próximo passo: procure outros contratos na fonte e, se houver, compare as datas com a fruição do benefício.

#### Exemplo 4: doação a eleito antes do benefício

*Fictício.* Um sócio da Empresa Delta, que já era sócio em 2022, doou à campanha de um candidato que se elegeu deputado estadual naquele ano. Em março de 2024, dentro do mandato, a empresa recebeu o benefício. A ficha mostra o cartão **Doação a eleito antes do benefício**, marcado como **uso restrito**, que cita só o ano, o cargo e o tipo da ligação, sem nome nem CPF. O cartão não prova que a doação tenha relação com o benefício: a doação é permitida, o deputado em geral não concede benefício (quem decide é o Executivo, pela CPPDE e pela SEFAZ) e empresas grandes doam a muitos candidatos. Próximo passo: confirme as datas no TSE e no processo, veja o papel do eleito na concessão e abra as outras raízes que o cartão liga ao mesmo doador. Em **Benefícios fiscais e incentivos**, a caixa **Só empresas com doação a eleito antes do benefício** lista todas as empresas com esse cartão.

#### Um roteiro em seis passos

1. Abra a **base de benefícios fiscais** e busque a empresa, o CNPJ ou o processo.
2. Clique em **Ver a biblioteca de caminhos de verificação** ou abra `/painel/caminhos`.
3. Escolha uma trilha pela pergunta; leia o que ela não prova antes de tirar qualquer conclusão.
4. Na ficha da empresa ou do contrato, use **Onde continuar** para abrir a fonte e comparar as datas.
5. Use **Copiar roteiro de verificação** para levar as perguntas para a sua planilha ou para o ofício.
6. Se o cartão ajudou, não se aplica ou já era conhecido, clique em **Deu retorno?**; a equipe lê os retornos na área interna.

As seções a seguir explicam as trilhas, as regras, a acessibilidade, o retorno e os limites, para quem precisa conferir os números.

### 31.1 A biblioteca e as dez trilhas

A biblioteca tem dez trilhas. Seis aparecem também como cartões gerais na base de benefícios; todas podem aparecer contextualizadas na ficha da empresa quando a regra se aplica. A ficha do contrato usa a trilha de contrato.

| Trilha | O que compara |
| --- | --- |
| Benefício e contrato no mesmo período | O período do benefício da SEFAZ com as datas dos contratos e das licitações ligados à empresa |
| Benefício e sanção no mesmo período | As datas das sanções do SIGA, CEIS/CNEP e TCE-RJ com o período do benefício |
| Outra raiz do grupo com benefício | A base de vínculos com as duas bases de benefícios, para achar outras raízes beneficiárias ligadas à mesma |
| Mudança societária ou abertura perto do benefício | Datas de abertura, entrada e saída de sócios e mudanças cadastrais com o início do benefício e o primeiro contrato |
| Incentivo da CPPDE em município diferente da matriz | O município declarado na CPPDE com o município da matriz no cadastro da Receita |
| Benefício e licitação no mesmo período | O período do benefício com as publicações de licitação ligadas à raiz |
| Renúncia e contrapartidas declaradas | Renúncia, investimento e empregos declarados na CPPDE com porte, capital social e contratos |
| SEFAZ e CPPDE: a mesma empresa em duas fontes | Processo, norma, tipo, resultado e datas nas duas bases |
| Dados restritos: servidores e doações | Sócios de beneficiárias com servidores e doações eleitorais, na área interna |
| Doação a eleito antes do benefício (uso restrito) | Doações eleitorais da empresa, de sócio que já era sócio ou do eleito sócio, com a data de referência do benefício e o mandato |

### 31.2 Regras determinísticas

Os cartões não são gerados por texto livre nem por modelo de linguagem. Eles nascem de regras fixas e auditáveis:

- **Contrato:** contrato do Diário (início da vigência, assinatura ou publicação) ou do SIGA com data compatível com a fruição de um benefício da SEFAZ.
- **Sanção:** sanção com início e fim compatíveis com a fruição.
- **Grupo:** outra raiz ligada em `empresa_vinculo` que também esteja nas bases de benefícios; o cartão lista até cinco raízes.
- **Tempo:** evento societário ou cadastral a até 180 dias do início de um benefício ou do primeiro contrato, ou abertura da empresa a até 365 dias; a saída de sócio é inferida entre edições.
- **Município:** incentivo deferido da CPPDE em município diferente do município da matriz.
- **Licitação:** publicação de licitação ligada à empresa em data dentro do período do benefício.
- **Valores:** linha da CPPDE com renúncia, investimento ou empregos em número.
- **Fontes:** empresa presente nas duas bases.
- **Doação a eleito (uso restrito, fora do score; tipologia T26 do catálogo):** a data de referência R é a mais antiga entre o início de fruição na SEFAZ e o protocolo deferido na CPPDE. O cartão aparece quando a empresa, sócio que já era sócio (`era_socio` "sim") ou o eleito sócio consta em `empresa_doacao` como doador a candidato **eleito**, a doação é de data até R (sem data, vale 1º de outubro do ano da eleição; para o eleito sócio a data é ignorada) e R cai dentro do mandato: governador e vice pelo `Empresas::mandatoGovernador`, deputado estadual e federal de 1º de fevereiro do ano seguinte a 31 de janeiro do quinto ano, senador até 31 de janeiro do nono ano. Dois contextos só acrescentam frase: sócio que entrou entre 1º de outubro da eleição e R, e o mesmo doador (nome, CPF mascarado, ano e candidato) em outra raiz com benefício, listada em até cinco links. O aviso de sobrenome igual ao do eleito não foi implementado.

A SEFAZ-RJ fornece o período do benefício. A CPPDE não traz vigência; quando só há CPPDE, o cartão diz que a comparação de datas fica limitada. Quando a base não tem data de início, o cartão não inventa intervalo.

### 31.3 A lista expansível e o roteiro

A lista usa HTML comum: cada trilha é um `<details>` com `<summary>`. Sem JavaScript, todas as linhas ficam abertas e legíveis; com JavaScript, a lista vira um índice compacto, cada linha abre ao clique e a trilha apontada no endereço (âncora) abre sozinha. O sumário é alcançável pelo teclado e tem foco visível. A impressão abre todas as trilhas e esconde só o retorno e o roteiro copiável. Nada roda em rotação automática.

O **Copiar roteiro de verificação** abre um texto puro com os cartões aplicáveis, o que conferir, o limite, as fontes e os links. A cópia usa o botão progressivo do painel: sem JavaScript o botão não aparece, mas o texto continua visível para copiar à mão.

### 31.4 Retorno estruturado

Cada cartão traz o formulário **Deu retorno?** com três botões: **Ajudou**, **Não se aplica** e **Já sabia**. O retorno é enviado ao painel com o token CSRF da sessão, sem texto livre. Fica na tabela `caminho_feedback` (migração 071), ligado ao identificador do link de acesso; uma chave única evita contar duas vezes o mesmo retorno do mesmo acesso. A leitura fica na área interna, em `/interno/?p=retornos-caminhos`, com o resumo por trilha e os últimos retornos. O retorno serve para revisar a clareza e a utilidade das trilhas; não é uma decisão sobre empresa ou contrato e não contém nome de pessoa nem CPF.

### 31.5 Limites e o que conferir

- Endereço, telefone ou e-mail em comum podem ser de contabilidade, escritório ou compartilhamento; vínculo detectado não é controle comum.
- Sanção de outro ente ou esfera pode não alcançar o Estado; o cartão manda conferir o alcance e as datas.
- A Receita Federal não publica a data de saída de sócio; a saída é inferida entre edições e pode ter defasagem.
- A renúncia da CPPDE é uma estimativa hipotética em cinco anos, não o valor efetivamente deixado de arrecadar; investimento e empregos são declarados, não verificados pelo painel.
- O Diário costuma publicar apenas a vencedora da licitação; a cobertura de participantes é parcial.
- Um cartão que não aparece não é atestado: as bases têm cobertura limitada, e a ausência de cruzamento não prova nada.

## 32. Boletim diário do SIGA

### Em palavras simples: o que é o Boletim diário do SIGA

Pense na caixa de correio de um prédio. Todo dia chega correspondência, e a maior parte é conta de sempre. O porteiro não abre nada: ele só separa o que **chegou hoje pela primeira vez** do que já estava lá, e coloca num cesto à parte as cartas que sumiram uma tarde e voltaram. O Boletim diário do SIGA faz isso com os contratos do Portal de Compras do Estado. Toda manhã ele separa os contratos **novos** da carga do dia e olha neles com três regras fixas e simples. Pergunta que a tela responde: **o que apareceu hoje no SIGA que vale uma conferência rápida?**

#### Por que isso importa

O SIGA é recarregado inteiro todo dia, então "o que mudou" não se vê a olho nu. Sem a separação, o analista ou olha tudo (e se cansa) ou olha nada. O boletim reduz o dia a uma lista curta de pistas, cada uma com o fato, o número e a explicação inocente mais comum ao lado. Fadiga de alerta é um risco real: por isso a mesma lista traz **separados** o fato novo, a reaparição e a simples recarga, e só o primeiro gera sinal.

#### O que a tela não é

Não é acusação e **não muda o score nem a fila**. Não usa inteligência artificial e não envia e-mail: é uma página, lida por quem tem o link do painel. Os dados são os do SIGA na data da carga; o PDF e o registro oficial é que valem. Sinal não é irregularidade: é pista para verificação.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Contrato novo | Código de contrato que apareceu **pela primeira vez** na carga do dia **e** cuja data de contratação é de até 30 dias antes do boletim (ou não tem data válida) |
| Entrada tardia | Código visto pela primeira vez, mas com data de contratação de mais de 30 dias antes do boletim: contrato antigo que só agora apareceu no arquivo aberto do SIGA. Fica numa lista à parte e **não entra nas regras nem gera sinal** |
| Sem extração nova | O SIGA não atualizou o arquivo de contratos naquele dia (a data de extração é a mesma da véspera). O boletim diz isso em vez de "nenhum contrato novo", porque o zero seria falso |
| Cancelado ou rejeitado | O contrato novo já chegou com esse status no SIGA. **Não entra na contagem, no valor nem nas regras**; a tela diz quantos foram, o valor e os códigos |
| Recarga | O contrato já estava na carga anterior e continua. Não aparece no boletim |
| Reaparição | O contrato já tinha sido visto, faltou em uma carga e voltou. Fica numa lista à parte e **não gera sinal**; costuma ser instabilidade da fonte |
| Concentração do dia | Um único fornecedor soma metade ou mais do valor dos contratos novos do dia (regra abaixo) |
| Repetição no mesmo dia | O mesmo fornecedor, na mesma unidade, com três ou mais contratos novos na mesma data de contratação |
| Mesmo processo | Contratos repetidos que vêm todos do mesmo processo: provável certame com vários itens. Fica listado, mas **não conta como sinal** |
| Preço acima da mediana | Item de contrato novo que atende ao mesmo critério do alerta de Alertas de contratação |
| Itens ainda não carregados | O arquivo de itens do SIGA ainda não trouxe os itens daquele contrato: não há comparação de preço, e isso não significa que o preço esteja normal |

#### Como a tela está organizada

1. **Abertura e aviso.** O título, o aviso de que os sinais são pistas e o lembrete de que "novo" é primeira aparição com data de contratação recente; contrato antigo vai para a entrada tardia. O primeiro dia só marca a base: nenhum contrato que já existia entra como novo.
2. **Quatro números.** Contratos novos, valor dos contratos novos, sinais para verificar e reaparições. Contratos que já chegaram cancelados ou rejeitados ficam fora desses números, ditos numa linha logo abaixo.
3. **Concentração do dia.** Só olha dias com cinco ou mais contratos novos. Mostra o fornecedor que soma **50% ou mais** do valor novo do dia **e pelo menos R$ 1 milhão**, com a parcela, o valor e o total do dia.
4. **Repetição no mesmo dia.** Mesmo fornecedor (raiz do CNPJ), mesma unidade e mesma data de contratação, com **três ou mais** contratos novos. Com dois ou mais processos distintos é sinal. Com um só processo é apenas listado, como "mesmo processo, provável itens de um único certame".
5. **Preço acima da mediana do Estado.** Os itens dos contratos novos que atendem exatamente ao critério do alerta existente: cinco ou mais compras no ano, três vezes a mediana ou mais, excesso de R$ 1 milhão ou mais, sem suspeita de unidade e quantidade maior que 1. Cada linha traz descrição, quantidade, valor unitário, mediana, razão e número de compras, e a frase **confira a unidade de fornecimento antes de comparar**.
6. **Reaparições.** A lista dos contratos que voltaram, sem sinais.
7. **Entrada tardia.** Quantos contratos antigos só agora apareceram no arquivo do SIGA, o valor, a contagem por ano da contratação e os 50 de maior valor. Não entram nas regras acima.
8. **Últimos boletins.** Os 30 boletins mais recentes (dia sem extração nova aparece como "sem extração nova"), cada um com link; `?dia=AAAA-MM-DD` abre um dia específico, e um dia inválido abre o mais recente.

![O boletim separa o contrato novo da recarga e da reaparição; só o novo passa pelas três regras](/assets/manual/cap32-boletim.svg)

#### Exemplo 1: a concentração que é uma ata grande

*Os nomes e valores abaixo são fictícios.* Num dia com seis contratos novos que somam R$ 10 milhões, a Empresa Alfa aparece com R$ 6 milhões, 60% do dia. A tela mostra a parcela, o valor e o total. Isso não diz que há problema: um órgão pode ter fechado uma compra grande num único contrato naquele dia. **Próximo passo:** abra a ficha da empresa pelo link e confira o objeto e a modalidade do contrato.

#### Exemplo 2: a repetição que é um certame só

*Fictício.* A Empresa Beta tem quatro contratos novos na Secretaria X na mesma data. Todos são do mesmo processo. A tela os lista em "mesmo processo, provável itens de um único certame" e **não conta como sinal**: é o que acontece quando um pregão tem vários lotes. Se os quatro viessem de três processos diferentes, aí sim seria um sinal, com a explicação legítima ao lado (compras independentes no mesmo dia). **Próximo passo:** nos dois casos, o que decide é o objeto de cada processo.

#### Exemplo 3: o preço que é caixa contra unidade

*Fictício.* Um item aparece com valor unitário cinco vezes a mediana. Antes de concluir qualquer coisa, a frase da tela manda conferir a unidade de fornecimento: se o item foi comprado por caixa e a mediana é por unidade, a diferença é só de embalagem. **Próximo passo:** abra o contrato e leia a unidade no próprio registro.

#### Um roteiro em quatro passos

1. Abra o boletim do dia e leia os quatro números.
2. Para cada sinal, leia o fato, o número e a explicação ao lado.
3. Abra a ficha da empresa ou o contrato e confira a explicação inocente primeiro.
4. Só o que a conferência não explicar segue para a análise de quem decide; o boletim não decide nada.

### 32.1 Como "novo" é decidido

A carga do SIGA apaga e regrava a tabela de contratos todos os dias, então a data de contratação sozinha não diz quando o contrato entrou. O painel guarda, para cada código de contrato, o dia da primeira carga em que ele apareceu, o dia da última e, se houver, o dia em que reapareceu. O **primeiro dia** do boletim só semeia essa base: todos os contratos que já existiam ficam marcados como "já existia" e nunca são listados como novos. Depois disso: código nunca visto é novo; código visto na carga anterior é recarga; código visto antes, mas ausente na carga anterior, é reaparição. Rodar a carga duas vezes no mesmo dia não muda nada.

**Extração parada (sem extração nova).** O arquivo de contratos do SIGA às vezes não é atualizado no dia: a carga baixa o mesmo zip da véspera (mesma data de extração, ou mais velha). Nesse caso a carga regrava os contratos como sempre, mas **não marca nada como visto**: não há novo, reaparição nem mudança de última carga sobre arquivo parado. O boletim do dia grava "o SIGA não publicou extração nova", com a data da última extração, e **nenhuma regra é avaliada**. Isso não quer dizer que não houve contratos: quer dizer que não há fato novo para olhar. Em 18/12/2026 foi o que aconteceu, e o boletim antigo dizia "0 contratos novos", o que era falso.

**Novo e entrada tardia.** Só é "novo" o contrato visto pela primeira vez cuja data de contratação está a até **30 dias** antes do dia do boletim (ou não tem data válida). O resto é **entrada tardia**: contrato antigo que só agora apareceu no arquivo aberto do SIGA. Contrato com CPF ou com número que não passa como CNPJ não é entrada tardia: a carga não o traz para o painel, seja novo ou antigo. Entrada tardia é listada à parte, com o total, o valor, a contagem por ano e os 50 de maior valor, e **não conta para nenhuma regra**: um lote de contratos de anos atrás não é a concentração nem a repetição de um dia.

**Cancelado ou rejeitado.** Dos novos, saem os que já chegaram com status Cancelado ou Rejeitado no SIGA, o mesmo critério do fracionamento e da concentração no resto do painel. O boletim olha o status **do dia da carga**: contrato cancelado depois continua contado no boletim em que entrou.

### 32.2 As três regras e a versão

As regras são fixas e têm versão (`boletim-3`, desde 21/12/2026, quando os contratos cancelados ou rejeitados saíram da conta; a `boletim-2`, de 18/12/2026, separou a entrada tardia); mudar um limite sobe a versão. As três regras olham só os contratos novos recentes. Os limites são: concentração com **cinco ou mais** contratos novos no dia, parcela de **50%** ou mais e pelo menos **R$ 1 milhão**; repetição com **três ou mais** contratos novos de mesma raiz, unidade e data, sendo sinal só com **dois ou mais processos**; preço pelo critério único do alerta de Alertas de contratação (capítulo 29). Cada sinal sai com o fato, o número e a explicação legítima possível, na mesma linguagem do painel: pista, nunca acusação.

### 32.3 Geração e falha

Um boletim por dia de carga, gravado por `tools/boletim_siga.php` no fim da rotina diária. O cálculo termina antes de qualquer gravação: se algo falhar, o script sai com erro e o boletim anterior continua como estava. Dia com carga e sem contratos novos grava um boletim "nenhum contrato novo"; dia com o zip do SIGA parado grava "sem extração nova"; dia sem carga não grava nada. Não há envio por e-mail (decisão de 16/12/2026).

### 32.4 Limites e o que conferir

- Os primeiros boletins ainda não foram conferidos em produção (17/12/2026); os limites vêm do desenho e não foram calibrados com casos apurados.
- "Novo" é primeira aparição na carga com data de contratação de até 30 dias antes do boletim; o corte de 30 dias é uma escolha do desenho, não um dado do SIGA. Contrato antigo que só agora entrou vai para a entrada tardia, sem sinal: se um deles importa, só se vê na lista à parte.
- Dia com "sem extração nova" não diz nada sobre o que o Estado contratou naquele dia; o fato novo só será visto quando o SIGA publicar a extração seguinte, junto com os contratos acumulados.
- Itens ainda não carregados escondem o preço: a ausência de sinal de preço não é atestado.
- A raiz do CNPJ agrupa matriz e filiais; fornecedores do mesmo grupo econômico com raízes diferentes não se somam.
- A origem é o SIGA, que o IOERJ marca como sem valor legal; vale o PDF e o registro oficial.

## 33. Fonte: emendas parlamentares da ALERJ

### Em palavras simples: o que é a tela de Emendas parlamentares da ALERJ

Imagine uma vaquinha organizada por um vereador do prédio: ele escolhe uma entidade (a associação de moradores, digamos), a administração do prédio executa o pagamento e a entidade usa o dinheiro. Três pontas: quem indicou, quem executa, quem recebe. A **emenda impositiva** da ALERJ funciona assim: o deputado indica, uma secretaria do Estado executa e uma entidade é a beneficiária. A tela junta as três pontas e acrescenta o que o Estado já contratou ou sancionou na mesma entidade. Pergunta que a tela responde: **que entidades privadas recebem emenda por indicação de deputado, e o que mais o Estado tem com elas?**

#### Por que isso importa

A ficha da empresa já lê fundação e associação privada, mas não sabia quais delas recebem dinheiro por indicação de deputado. Ver as três pontas juntas ajuda a escolher o que conferir primeiro. **Receber emenda não é indício** de nada: a emenda é um instrumento legal e comum. A tela é contexto.

#### O que a tela não é

Não acusa ninguém, **não muda o score, a fila nem os padrões** e não afirma que o dinheiro chegou à entidade: o "pago" é o pago **da emenda**, no órgão que a executa, e não prova o repasse. Emenda "Impedida" tem impedimento técnico (regra da lei de diretrizes), não indica irregularidade.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Emenda impositiva | Emenda ao orçamento que o Estado é obrigado a executar. Cada uma tem número, deputado autor, valor, objeto, órgão executor e beneficiário |
| Deputados autores | Quem indicou as emendas daquela entidade (agente público, nome público) |
| Órgãos executores | A secretaria ou fundo que executa a emenda no orçamento |
| Valor das emendas | A soma do valor das emendas da entidade, de todos os exercícios carregados |
| Pago (da emenda) | O pago da execução da emenda, somado das linhas de execução; **não prova o repasse à entidade** (pode ter ido por convênio ou fundo) |
| Emendas impedidas | Quantas emendas da entidade constam como "Impedida" |
| Contratos no SIGA | Contratos do Portal de Compras com a mesma raiz de CNPJ, sem os cancelados ou rejeitados; mostra quantos, o valor e as unidades |
| Sanção | A mais recente do CEIS ou CNEP (pessoa jurídica), do SIGA ou do CADIM da ALERJ, de qualquer vigência, com a fonte e a data |
| Sem cadastro da Receita | A raiz do CNPJ não está na base da Receita carregada; só entra na lista se alguma emenda é da modalidade "5 - OSC" |

#### Como a tela está organizada

1. **Título e aviso.** O aviso: "Dados das emendas impositivas publicados pela ALERJ em (data da carga). O valor pago é da emenda, não prova o repasse à entidade. Emenda 'Impedida' tem impedimento técnico, não indica irregularidade. Receber emenda não é indício." O mesmo aviso aparece no bloco da ficha da empresa.
2. **O que o cruzamento mostra.** Quantas entidades, emendas e quanto valor; quantas têm contrato, quantas têm sanção e quantas estão sem cadastro da Receita. Os filtros são links: Todas, Com contrato no Estado (SIGA), Com sanção registrada, Com emenda impedida (`?f=`).
3. **A tabela.** Uma linha por entidade, em ordem do valor das emendas, com a entidade ligada à ficha. Lista vazia diz o motivo: base não carregada ou filtro sem resultado.
4. **Na ficha da empresa**, etapa 03, o bloco "Emendas parlamentares (ALERJ)" só aparece quando há emenda: ano, número, autor, valor, objeto, órgão executor, empenhado, pago e categoria, com o link da consulta da ALERJ. Uma entidade que só aparece nas emendas também abre a ficha, marcada "só nas emendas da ALERJ".

![A emenda liga o deputado autor, a secretaria que executa e a entidade beneficiária; o pago é o da emenda e não prova o repasse](/assets/manual/cap33-emendas.svg)

#### Exemplo 1: a associação com contrato

*Os nomes e valores abaixo são fictícios.* A Associação Modelo Beta recebeu duas emendas de deputados diferentes, somando R$ 150 mil, e tem um contrato de R$ 5 mil numa secretaria. A tela mostra tudo na mesma linha. Isso não diz que há problema: associações com emenda e contrato pequeno são comuns. **Próximo passo:** abra a ficha e confira se os objetos fazem sentido juntos.

#### Exemplo 2: a emenda impedida

*Fictício.* A Fundação Modelo Delta tem uma emenda marcada "Impedida". É um impedimento técnico: a emenda não cumpriu uma exigência da lei de diretrizes. **Próximo passo:** leia a categoria como fato do orçamento, não como acusação.

#### Exemplo 3: o pago que não chegou

*Fictício.* A tela mostra R$ 30 mil pagos para uma emenda de R$ 100 mil. O pago é da emenda, no órgão executor. Ele não diz que R$ 30 mil chegaram à entidade nem que o resto foi perdido. **Próximo passo:** se importa, peça o extrato do convênio ou da transferência ao órgão executor.

#### Um roteiro em quatro passos

1. Abra a lista e escolha o filtro (por exemplo, "Com sanção registrada").
2. Leia as três pontas: autor, órgão executor e entidade.
3. Abra a ficha da entidade e confira contratos, sanções e objeto.
4. Só o que a conferência não explicar segue para quem decide; a tela não decide nada.

### 33.1 De onde vêm os dados

Portal de transparência da ALERJ (lançado em 17/12/2026), JSON aberto, sem login: lista de exercícios, uma lista de emendas por ano (com o CNPJ do beneficiário) e a execução da despesa (dotação, empenhado, liquidado, pago), que tem várias linhas por emenda e é somada. `tools/doerj_alerj_emendas.py --carregar`, no cron diário depois da CGU. **200 não é sucesso:** um ano só é aceito se o corpo é JSON com colunas e linhas, o número de linhas é o declarado pela ALERJ e a execução cobre ao menos 95% das emendas; ano recusado mantém os dados anteriores.

### 33.2 Quem entra na lista

Só entidade privada: natureza jurídica 2xxx ou 3xxx na Receita, ou, sem cadastro, a que recebeu emenda da modalidade "5 - OSC". Ente público (natureza 1xxx) e emenda de finalidade definida sem cadastro ficam fora. Só as modalidades 3 (finalidade definida) e 5 (OSC) trazem CNPJ; execução direta, fundo a fundo e transferência especial vêm sem CNPJ e não aparecem. CNPJ com dígito verificador errado é descartado.

### 33.3 Limites e o que conferir

- A execução é da emenda, não do pagamento ao beneficiário: "pago" não prova o repasse.
- Emenda sem CNPJ válido não entra na lista por entidade.
- O contrato no SIGA é da raiz do CNPJ; o valor de entidade grande não diz nada sobre a emenda.
- Não é sinal novo: nada muda no score, na fila nem nos padrões. Cruzamentos adicionais (mesmo órgão, sócio em comum, concentração por autor) só entram depois de medidos.
- O Diário e o SIGA marcam o próprio conteúdo como sem valor legal quando for o caso; vale o registro oficial.

## 34. Fonte: contratos da ALERJ

### Em palavras simples: o que é a tela de Contratos da ALERJ

Pense no mural da portaria de um prédio vizinho, o da Assembleia Legislativa (ALERJ), com a lista das empresas que prestam serviço a ele hoje: quem limpa, quem faz a manutenção, quem fornece o café. A pergunta que o painel faz é: **essa mesma empresa também presta serviço ao nosso prédio, o Executivo do Estado? E o que mais sabemos dela?** A tela junta o mural da ALERJ com os contratos do Executivo (o SIGA), as sanções e os vínculos que o painel já conhece.

#### Por que isso importa

Quem fornece a dois Poderes ao mesmo tempo aparece em mais de uma base, e a ficha da empresa não mostrava o lado da ALERJ. Ver os dois lados ajuda a escolher o que conferir primeiro. **Contratar com a ALERJ não é indício** de nada: é contratação pública comum. A tela é contexto.

#### O que a tela não é

Não acusa ninguém, **não muda o score, a fila nem os padrões**, e **não diz se o contrato foi assinado durante uma sanção**: a página da ALERJ não traz data de início nem de fim (vêm "-" em todos os contratos lidos em 18/12/2026), então essa conta não dá para fazer. Também não é o histórico: a página mostra só os contratos em vigor.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Contrato em vigor | O que a página de transparência da ALERJ mostra no dia da carga. Em 18/12/2026, todos vinham com a situação "Em Vigor" |
| Em vigor na última carga | Quantos contratos da empresa a página ainda mostrava na última leitura. O que sai da lista não é apagado: fica no painel, marcado como "não aparece mais" |
| Contratos no SIGA | Contratos do Portal de Compras do Estado com a mesma raiz de CNPJ, sem os cancelados ou rejeitados: quantos e quanto valem |
| Sanções | Quantas sanções a empresa tem, de qualquer fonte (SIGA, CEIS, CNEP, CADIM) e de qualquer vigência, e se alguma está vigente |
| Vínculos | Quantas outras empresas têm par de vínculo com esta (sócio em comum, endereço, telefone, e-mail), como na ficha |
| Nível no score | O nível da empresa no score por empresa, só se o score já estava calculado; a tela nunca dispara o cálculo |

#### Como a tela está organizada

1. **Título e aviso.** O aviso: "Contratos em vigor publicados pela ALERJ, lidos em (data da carga). A ALERJ é o Poder Legislativo: contratar com ela não é indício e não entra no score. A página da ALERJ não traz data de início nem de fim; por isso não dá para saber se um contrato foi assinado durante uma sanção." O mesmo aviso aparece no bloco da ficha.
2. **O que o cruzamento mostra.** Quantas empresas, contratos e valor; quantas têm contrato no SIGA, sanção ou vínculo; quantos contratos da última carga ficaram de fora por não terem CNPJ válido. Os filtros são links: Todas, Com contrato no Executivo (SIGA), Com sanção registrada, Com vínculo societário ou de contato, Fora da última carga (`?f=`).
3. **A tabela.** Uma linha por empresa, em ordem do valor dos contratos, com a empresa ligada à ficha. Lista vazia diz o motivo: base não carregada ou filtro sem resultado.
4. **Na ficha da empresa**, etapa 03, o bloco "Contratos com a ALERJ" só aparece quando há contrato: número, valor, objeto, modalidade, situação e se ainda aparece na página, com o link da consulta da ALERJ. Uma empresa que só aparece nos contratos da ALERJ também abre a ficha, marcada "só nos contratos da ALERJ".

![A mesma empresa fornece à ALERJ e ao Executivo; a tela junta os dois lados, com sanções e vínculos, e não diz se o contrato foi assinado durante uma sanção](/assets/manual/cap34-alerj-contratos.svg)

#### Exemplo 1: a empresa dos dois lados

*Os nomes e valores abaixo são fictícios.* A Empresa Modelo Alfa tem dois contratos em vigor com a ALERJ, somando R$ 6 mil, e um contrato de R$ 7 mil numa secretaria do Executivo. A tela mostra tudo na mesma linha. Isso não diz que há problema: fornecer a dois Poderes é comum. **Próximo passo:** abra a ficha e confira se os objetos fazem sentido juntos.

#### Exemplo 2: a sanção sem data de contrato

*Fictício.* A Empresa Modelo Beta tem contrato com a ALERJ e uma suspensão registrada no CADIM. A tela mostra "1 sanção". Ela **não** diz se o contrato é anterior ou posterior à suspensão, porque a ALERJ não publica as datas do contrato. **Próximo passo:** se importa, peça à ALERJ a data de assinatura (pedido de acesso à informação) e compare com a vigência da sanção na ficha.

#### Exemplo 3: o contrato que sumiu da lista

*Fictício.* Um contrato aparecia na carga de ontem e não aparece na de hoje. A tela o mostra como "não aparece mais (visto por último em ...)". Isso **não** diz que foi encerrado ou rescindido: só que a página deixou de mostrá-lo. **Próximo passo:** trate como pergunta, não como fato.

#### Um roteiro em quatro passos

1. Abra a lista e escolha o filtro (por exemplo, "Com contrato no Executivo (SIGA)").
2. Leia as colunas: contratos na ALERJ, contratos no SIGA, sanções e vínculos.
3. Abra a ficha da empresa e confira objetos, sanções e vínculos.
4. Só o que a conferência não explicar segue para quem decide; a tela não decide nada.

### 34.1 De onde vêm os dados

Portal de transparência da ALERJ, HTML aberto, sem login (`orcamento-e-financas/contratos/dados`). A página mostra 25 contratos por vez e o total ("N contratos encontrados"); a paginação funciona por `?contratos=2`, `?contratos=3`. `tools/doerj_alerj_contratos.py --carregar`, no cron diário depois do CADIM, lê todas as páginas, com pausa de 2 s entre os pedidos e 15 s de limite por tentativa (um dos dois endereços da ALERJ não responde). **200 não é sucesso:** a carga inteira é recusada, e a tabela fica como estava, se faltar o total declarado, se uma página vier sem os contratos, se um cartão sair do formato (sem número, sem nome, valor ilegível), se a soma dos cartões for diferente do total declarado ou se o total for menor que 20 ou que 80% do da carga anterior. Os CNPJs entram na exportação para a Receita, que traz cadastro e sócios.

Em 18/12/2026: 56 contratos, todos "Em Vigor" e do tipo "Despesa", R$ 124,5 milhões, 55 com CNPJ válido (40 raízes) e 1 descartado. Das 40 raízes, 26 têm contrato no SIGA (R$ 1,73 bilhão no Executivo), 5 têm sanção de alguma fonte e nenhuma é beneficiária de emenda.

### 34.2 Quem entra na lista

Só contrato com documento de 14 dígitos e dígito verificador válido. Qualquer outro documento (pessoa física, número curto ou ausente) é descartado sem gravar nem mostrar nome ou documento, e só entra na contagem de "ficaram de fora". Data de início, data de fim, fiscal e documento do contrato vêm "-" na origem: quando a ALERJ passar a publicá-los, o painel os grava.

### 34.3 Limites e o que conferir

- A página só mostra os contratos em vigor; o histórico dos encerrados não está disponível. O que sai da lista fica no painel com o `visto_ultimo` antigo ("não aparece mais"), sem afirmar encerramento.
- Sem data de início, não há como saber se o contrato foi assinado durante uma sanção: por isso não há fator novo no score.
- A raiz do CNPJ agrupa matriz e filiais; o contrato no SIGA e a sanção são da raiz.
- Não é sinal novo: nada muda no score, na fila nem nos padrões.
- Contratos encerrados, datas e as licitações da ALERJ dependem de pedido à ALERJ (acesso à informação) e ficam para depois.

## 35. Fonte: licitações da ALERJ

### Em palavras simples: o que é a tela de Licitações da ALERJ

Pense no quadro de editais na entrada da Assembleia Legislativa (ALERJ): cada cartaz diz o que ela vai comprar, quando será a sessão, quanto ela estima gastar e onde pegar o edital. A tela de Licitações da ALERJ copia esse quadro todo dia e guarda o que já viu. A pergunta que ela ajuda a responder é: **o que a ALERJ está para comprar, e quando?**

#### Por que isso importa

Acompanhar as compras que a ALERJ abre ajuda a saber, com antecedência, qual contrato pode aparecer depois. A lista mostra o objeto, a data da sessão, o valor estimado e os documentos (edital, termo de referência, planta), que abrem no próprio site da ALERJ.

#### O que a tela não é

Não acusa ninguém. **Não traz vencedor nem CNPJ**: a página da ALERJ não publica nem um nem outro, então a lista **não se liga às empresas, à ficha nem ao score**. É uma lista de acompanhamento. O contrato que resulta de uma licitação aparece, se aparecer, em Contratos da ALERJ (capítulo 34), sem ligação explícita. Também não é o histórico completo: a página só deixa ler as 20 primeiras licitações de cada modalidade.

#### As palavras que aparecem na tela

| Palavra | O que quer dizer |
| --- | --- |
| Licitação aberta | No painel: situação "Ativa" e sessão de hoje em diante. É um critério do painel; a ALERJ não usa a palavra "aberta" |
| Sessão | A data e a hora que o cartão mostra como "Data:", em geral a da abertura das propostas |
| Valor estimado | O valor que a ALERJ estima para a compra. Nem toda licitação traz (100 de 107 em 18/12/2026) |
| Modalidade (letra) | A letra que a ALERJ mostra (C, E, L, O, P, R ou T). O nome ao lado é inferido pelo painel (veja a tabela abaixo) |
| Documentos | Arquivos ZIP com o edital e os anexos, hospedados pela ALERJ. O painel só liga para eles; não os guarda |
| Não aparece mais na página | A licitação foi vista antes e a página deixou de mostrá-la. Não diz que foi encerrada |

#### Como a tela está organizada

1. **Título e aviso.** O aviso: "Licitações publicadas pela ALERJ no Sistema de Controle de Licitações, lidas em (data da carga). A página só deixa ler as 20 primeiras de cada modalidade (a paginação do site responde com erro); o Lupa guarda o que já viu. Não traz vencedor nem CNPJ: é acompanhamento, sem ligação com as empresas nem com o score. O nome da modalidade é inferido do prefixo dos documentos."
2. **O que a lista mostra.** Quantas licitações estão guardadas, quantas estão abertas, o valor estimado das abertas e a contagem por modalidade. Os filtros são links: Abertas (ativas, sessão de hoje em diante), Ativas, Suspensas ou canceladas e Todas (`?f=`).
3. **A tabela.** Sessão, licitação (título e processo), modalidade, situação, objeto, valor estimado e documentos. Em "Abertas" as sessões mais próximas vêm primeiro; nos outros filtros, as mais recentes. Lista vazia diz o motivo: base não carregada ou filtro sem resultado.

![A página da ALERJ mostra só as 20 primeiras licitações de cada modalidade; o Lupa guarda o que já viu e mostra a lista de editais, sem vencedor, sem CNPJ e fora do score](/assets/manual/cap35-alerj-licitacoes.svg)

#### Exemplo 1: a licitação que abre na semana que vem

*Os dados abaixo são fictícios.* Um pregão eletrônico de limpeza, com sessão na próxima terça e valor estimado de R$ 1,2 milhão, aparece em "Abertas". **Próximo passo:** abra o edital (o link leva ao site da ALERJ) e leia o objeto e as exigências. A tela não diz quem vai ganhar.

#### Exemplo 2: a licitação que sumiu

*Fictício.* Uma licitação aparecia na carga de ontem e não aparece na de hoje. A tela a mostra com "não aparece mais na página". Isso **não** diz que foi encerrada: a página mostra só as 20 primeiras de cada modalidade, e uma licitação nova pode empurrar outra para fora da janela. **Próximo passo:** trate como pergunta, não como fato.

#### Exemplo 3: a letra que parece um nome

*Fictício.* A coluna mostra "E · Pregão eletrônico". A ALERJ mostra só a letra E; o nome vem do prefixo dos documentos (PE). **Próximo passo:** se o nome importa, confirme no edital.

#### Um roteiro em quatro passos

1. Abra a lista em "Abertas" e veja as sessões mais próximas.
2. Leia o objeto e o valor estimado de cada uma.
3. Abra o edital pelo link, que leva ao site da ALERJ.
4. Só o que a conferência não explicar segue para quem decide; a tela não decide nada.

### 35.1 De onde vêm os dados

Portal de transparência da ALERJ (`transparencia.alerj.rj.gov.br/licitacoes`), HTML aberto e renderizado no servidor, sem login, com a seção "Licitações publicadas" e a mensagem "Dados oficiais do Sistema de Controle de Licitações (SCL)". Cada licitação é um cartão com a letra e a situação, o título, o processo, a data da sessão, o objeto, o valor estimado (quando há) e os documentos (quando há). Em 18/12/2026 **a paginação não funcionava**: `?licitacoes=2` em diante responde 200 com "Não foi possível consultar o SCL neste momento" e nenhum cartão, e `page=` e `per_page=` são ignorados. O filtro `?modalidade=<letra>` funciona e traz as 20 primeiras de cada modalidade: C 20, E 20, L 5, O 2, P 20, R 20 e T 20, **107 licitações distintas de umas 840** (a página anuncia 42 páginas). O formulário só mostra as letras; o painel lê as recentes em E, L e O (2025 e 2026) e as antigas em C, P, R e T (2013 a 2024).

`tools/doerj_alerj_licitacoes.py --carregar`, no cron diário depois dos contratos da ALERJ, faz um pedido por letra, com pausa de 2 s entre os pedidos e 15 s de limite por tentativa, e grava `alerj_licitacao` (migração 079) numa transação, atualizando o que já existe pelo id do SCL. **200 não é sucesso:** a carga inteira é recusada, e a tabela fica como estava, se alguma página trouxer "Não foi possível consultar o SCL", se faltar a seção "Licitações publicadas" ou o filtro de modalidade, se um cartão sair do formato (sem id, sem letra e situação, sem título ou com data ilegível), se um cartão tiver letra diferente da do filtro, ou se o total distinto for menor que 50 ou que 80% do da carga anterior. Letra nova no filtro só gera um aviso impresso. Os arquivos não são baixados.

### 35.2 O que significam as letras

A ALERJ não explica as letras. O painel as mostra e dá o nome provável, inferido do prefixo dos nomes dos documentos:

| Letra | Nome provável (inferido) | Prefixo observado nos documentos |
| --- | --- | --- |
| C | Convite | CV |
| E | Pregão eletrônico | PE |
| L | Não identificada | sem prefixo conclusivo (termos de referência; o título é "Processo") |
| O | Chamamento público | arquivo "Chamamento" |
| P | Concorrência | CP, CC |
| R | Pregão presencial | PP |
| T | Tomada de preços | TP |

### 35.3 Limites e o que conferir

- Só as 20 primeiras de cada modalidade: o histórico cresce pelo que o Lupa vai vendo. Se a paginação do site voltar a funcionar, o coletor passa a seguir as páginas (o formato do cartão é o mesmo).
- O nome da modalidade é inferência. Confirme no edital.
- Sem vencedor e sem CNPJ: não há cruzamento com as empresas, com o SIGA, com as sanções nem com o score. A lista é fora do score, da ficha e dos padrões.
- O valor estimado não é o valor contratado.
- A licitação que sai da página fica no painel, marcada, sem afirmar encerramento.
- A decisão de montar um coletor, e não pedir os dados à ALERJ (acesso à informação), é do usuário do projeto, de 18/12/2026.

# Apêndices

## Apêndice A. Tabela-resumo dos pesos

A mesa documental e o Próximo passo (Capítulo 30) não acrescentam fatores nem alteram pesos.

Os quatro atalhos por tarefa e as cinco perguntas da Visão geral (18/12/2026) usam as telas e os filtros existentes. Os mapas ficam fora da abertura e também não pontuam. Nenhum peso ou nível muda.

A exploração de fluxos, incluída em 03/12/2026, tem peso zero no score.

Conferida contra `Empresas::PESOS`, `PESOS_CONTRATO`, `fatoresQueContam`, `GRUPOS_CONTRATO` e `nivelRisco` em 27/11/2026. Todos os pesos e cortes são escolha do projeto. Evidência e validação vêm da tipologia do catálogo (Capítulo 1).

**Cortes:** faixa alta ≥ 50; média ≥ 25; baixa < 25. O nível alto exige ainda convergência (fatores de 2 das 3 perguntas) ou violação objetiva (`sancao_vigente` na empresa; `sancionada_na_assinatura` e `emergencial_irregular` no contrato); sem isso, a faixa alta fica em médio. `valor_alto` e `valor_medio` pesam 0 (contexto). Soma limitada a 100. Em cada grupo, só o fator mais grave conta.

### A.1 Score por empresa

| Fator | Peso | Grupo | Tipologia | Evidência | Validação |
| --- | --- | --- | --- | --- | --- |
| `sancao_vigente` | 30 | Sanção | T07 | lei | nenhuma |
| `sucede_sancionada` | 30 | Sucessão | T08 | lei | nenhuma |
| `condenada_lei_12846` | 25 | Sanção | T21 | lei | nenhuma |
| `servidor_mesmo` | 25 | Servidor | T10 | jurisprudência | nenhuma |
| `socio_sancionado` | 20 | — | T08 | lei | nenhuma |
| `fracionamento` | 20 | — | T01 | lei | nenhuma |
| `dispensa_em_serie` | 20 | — | T23 | lei | fraca |
| `sancao_outro_ente` | 15 | Sanção | T07 | lei | nenhuma |
| `sucessao` | 15 | Sucessão | T09 | opinião (critério do projeto) | nenhuma |
| `socio_mesmo_orgao` | 15 | — | T11 | jurisprudência | fraca |
| `situacao` | 15 | — | T06 | auditoria | nenhuma |
| `servidor` | 12 | Servidor | T10 | jurisprudência | nenhuma |
| `recem_aberta` | 12 | — | T05 | auditoria | nenhuma |
| `capital_irrisorio` | 10 | — | T05 | auditoria | nenhuma |
| `concorrente_ligado_dono` | 25 | Concorrente ligado | T11 | jurisprudência | fraca |
| `concorrente_ligado_contato` | 10 | Concorrente ligado | T11 | endereço, telefone ou e-mail, sem S.A., estatal nem capital de R$ 100 mi ou mais | fraca |
| `sancao_anterior` | 10 | Sanção | T07 | lei | nenhuma |
| `concentracao` | 10 | — | T02 | estudo | média |
| `escalada` | 10 | — | T03 | opinião | nenhuma |
| `valor_alto` | 0 | Valor | T18 | contexto (materialidade, sem pontos) | nenhuma |
| `contato_mesmo_orgao` | 8 | — | T11 | jurisprudência | fraca |
| `heterogeneo` | 8 | — | T04 | opinião | fraca |
| `ex_servidor` | 6 | Servidor | T10 | jurisprudência (sem vedação geral na lei) | nenhuma |
| `cnpj_divergente` | 5 | — | T19 | opinião (qualidade de dado) | nenhuma |
| `valor_medio` | 0 | Valor | T18 | contexto (materialidade, sem pontos) | nenhuma |

### A.2 Score por contrato

| Fator | Peso | Grupo | Tipologia | Evidência | Validação |
| --- | --- | --- | --- | --- | --- |
| `sancionada_na_assinatura` | 30 | — | T07 | lei | nenhuma |
| `emergencial_irregular` | 25 | Direta | T15 | lei | fraca |
| `dispensa_em_serie` | 25 | Direta | T23 | lei | fraca |
| `empresa_alto` | 20 | Empresa | T19 | opinião (herança) | nenhuma |
| `emergencial` | 15 | Direta | T15 | lei | fraca |
| `aditivo_apos_fim` | 15 | — | T16 | lei | fraca |
| `pago_acima` | 15 | — | T16 | lei | fraca |
| `prazo_curto` | 15 | — | T14 | lei | fraca |
| `empresa_medio` | 10 | Empresa | T19 | opinião (herança) | nenhuma |
| `valor_alto` | 0 | Valor | T18 | contexto (materialidade, sem pontos) | nenhuma |
| `contratacao_direta` | 8 | Direta | T15 | lei | fraca |
| `vigencia_longa` | 8 | — | T16 | lei | fraca |
| `muitos_aditivos` | 8 | — | T16 | lei | fraca |
| `concorrente_ligado_dono` | 25 | Concorrente ligado | T11 | jurisprudência | fraca |
| `concorrente_ligado_contato` | 10 | Concorrente ligado | T11 | endereço, telefone ou e-mail, sem S.A., estatal nem capital de R$ 100 mi ou mais | fraca |
| `proposta_unica` | 5 | — | T13 | estudo | média |
| `prorrogacoes_curtas` | 10 | — | T16 | lei | fraca |
| `rescindido` | 5 | — | T19 | opinião | nenhuma |
| `valor_medio` | 0 | Valor | T18 | contexto (materialidade, sem pontos) | nenhuma |

### A.3 Fora do score

| Análise | Onde aparece | Capítulo |
| --- | --- | --- |
| Coincidências de datas (180 e 365 dias) | Painel e área interna | 17 |
| Indícios A, B e D das doações eleitorais | Painel e área interna; ficha pública só com frase | 19 |
| Exposição das pastas (cinco eixos) | Painel, aba Órgãos | 20 |
| Prazo de publicação no PNCP (art. 94) | Painel, aba PNCP e ficha do contrato | 20 |
| Tomada de contas no Diário | Painel, aba Tomada de contas | 23 |
| Decisões do TCE-RJ (votos que citam o CNPJ, medida classificada automaticamente) | Painel, ficha da empresa e resumo de triagem | 5 |
| Prazos críticos (vencimentos, vigência não lida e inconsistências, por pasta) | Painel, aba Prazos críticos | 25 |
| Preço de medicamento (mediana nacional do BPS e menor preço do Estado no ano) | Ficha do contrato e ficha da empresa | 9 |
| Benefícios fiscais e incentivos (SEFAZ-RJ/BEFIS e CODIN/CPPDE) | Tela Benefícios fiscais, ficha da empresa e grafo | 28 |
| Boletim diário do SIGA (contratos novos, três regras fixas, sem score) | Painel, aba Boletim SIGA | 32 |
| Caminhos de verificação (método e fontes; não decide) | Biblioteca de caminhos, ficha da empresa, ficha do contrato e base de benefícios | 31 |

### A.4 Limiares numéricos

| Regra | Valor | Natureza |
| --- | --- | --- |
| Recém-aberta | 0 a 12 meses antes do primeiro ato | escolha do projeto |
| Fracionamento | 3 ou mais dispensas do mesmo ramo, cada uma abaixo e a soma igual ou acima do limite legal do ano |
| Concentração | 50% do valor da unidade no ano; unidade com R$ 5 mi, 10 contratos, 3 fornecedores | referência técnica (OCP usa 40% ou Tukey) e escolha |
| Escalada | De R$ 1 a 100 mil, depois 20 vezes e R$ 1 mi em até 24 meses | escolha do projeto |
| Heterogêneo | 20 contratos, 5 áreas, nenhuma com 70% | mínimo: referência técnica (Cardinal); resto: escolha |
| Valor | R$ 1 mi e R$ 10 mi | escolha do projeto |
| Aditivo depois do fim | mais de 30 dias | tolerância: escolha do projeto |
| Pago acima | mais de 25% sem aditivo | norma (art. 125) |
| Vigência longa | 60 ou 120 meses por regime | norma |
| Muitos aditivos | 5 ou mais | escolha do projeto |
| Emergencial irregular | 12 meses + 30 dias (14.133) ou 180 + 30 dias (8.666); 90 dias a 36 meses entre elos; Jaccard ≥ 0,5 | prazos: norma; tolerância, janela e similaridade: escolha |
| Prazo curto | menos de 8 dias úteis (10 se todos os itens são serviço) | norma (art. 55) |
| Vínculo por contato | repetido em até 10 empresas na base | escolha do projeto |
| Exposição de pasta | percentil entre pastas com 30+ contratos | escolha do projeto |
| Janela de prazos críticos | 90 dias para vencidos recentes e futuros; 30/60/90 cumulativos | escolha do projeto |

## Apêndice B. Referências legais e técnicas

As referências que o projeto usa como fundamento, tiradas do catálogo de indícios (`docs/indicios/catalogo.yml`), do código e dos documentos de desenho. Algumas normas gerais (Constituição, art. 37; Código de Processo Penal, art. 239; LGPD; Lei 14.133, arts. 28, 74, 82 a 86, 89, 124 e 174) foram acrescentadas pelo manual para explicar conceitos e não fundamentam nenhuma regra do painel. "Conferida" quer dizer que o documento, ou uma reprodução fiel, foi aberto e lido; as não conferidas estão marcadas e não devem ser citadas como fundamento sem leitura prévia.

### B.1 Legislação

| Norma | Dispositivos usados | Onde no manual |
| --- | --- | --- |
| Constituição Federal | art. 37 (publicidade); art. 54 (vedação a parlamentar) | 3, 19 |
| [Lei 14.133/2021](https://www.planalto.gov.br/ccivil_03/_ato2019-2022/2021/lei/l14133.htm) (licitações) | arts. 9º, 14, 28, 55, 59, 68\*, 74, 75, 82 a 86, 89, 94, 106, 107, 124, 125, 156, 160, 174 | 3, 5, 10, 14, 15, 20 |
| [Lei 8.666/1993](https://www.planalto.gov.br/ccivil_03/leis/l8666cons.htm) (licitações, anterior) | art. 24, I, II e IV; art. 57, II | 3, 15 |
| Lei 13.303/2016 (estatais) | art. 71 (citado de memória no código) | 15 |
| [Lei 12.846/2013](https://www.planalto.gov.br/ccivil_03/_ato2011-2014/2013/lei/l12846.htm) (Anticorrupção) | arts. 5º, 6º, 14, 22, 23 | 5, 14 |
| Lei 13.709/2018 (LGPD) | art. 5º, I; art. 6º, III; art. 7º, § 3º | 21 |
| Lei 9.504/1997 (eleições) | arts. 23, 24 e 81 (citados de memória no desenho; a conferir) | 12, 19 |
| Lei 13.165/2015 | fim da doação de empresa | 19 |
| Código Penal | art. 337-E (contratação direta ilegal); art. 337-M (contratar inidôneo) | 14, 15 |
| Código de Processo Penal | art. 239 (indício) | 1 |
| Decretos 9.412/2018, 11.317/2022, 11.871/2023, 12.343/2024 e 12.807/2025 | atualização dos limites de dispensa | 3 |

\* Art. 68 da Lei 14.133 marcado como não conferido no catálogo (T06).

### B.2 Jurisprudência

| Decisão | Tese usada | Conferida |
| --- | --- | --- |
| STF, ADI 6890 (06/09/2024) | Recontratar a mesma empresa só é vedado na mesma emergência | sim |
| STF, ADI 4650 (2015) | Proibição de doação de empresa a campanha | citada no desenho |
| TCU, Ac. 1.798/2024-Plenário | Indícios somados provam conluio; parentesco sozinho, não | sim |
| TCU, Ac. 754/2015-Plenário | Empresas do mesmo grupo no mesmo pregão | sim |
| TCU, Ac. 1.156/2020-1ª Câmara | Refazer o emergencial é prorrogação indevida | sim |
| TCU, Acórdãos 1.842/2017, 1.122/2017, 2.240/2015, 154/2017 | Emergência por falta de planejamento | sim |
| TCU, Ac. 3.412/2013-Plenário | Fracionamento indevido | sim |
| TCU, Ac. 1.691/2020-Plenário | Vencedora recém-criada, sem empregados | sim |
| TCU, Acórdãos 1.511/2022 e 7.428/2019 | Sócio servidor ou parente do gestor | sim |
| TCU, Ac. 1.280/2025-Plenário | Preços idênticos ao orçamento sigiloso | sim |
| TCU, Súmula 248 | Convite exige 3 propostas válidas | **não** |
| STJ, Súmula 645 | Fraude à licitação é crime formal | **não** (lida em página de terceiro) |

### B.3 Guias de órgãos de controle e organismos

- Open Contracting Partnership, [*Red Flags in Public Procurement*](https://open-contracting.org/wp-content/uploads/2024/12/OCP2024-RedFlagProcurement-1.pdf) (2024): 73 indicadores; usados R003, R011, R040, R048, R049, R050, R052, R055, R064 e outros. Conferido.
- Transparência Brasil, [*Métodos de detecção de fraude e corrupção em contratações públicas*](https://www.gov.br/dnit/pt-br/acesso-a-informacao/acoes-e-programas/integridade/MetodosDetecodeFraude.pdf) (2019). Conferido.
- Banco Mundial, *Warning Signs of Fraud and Corruption in Procurement*. Conferido.
- OCDE, *Guidelines for Fighting Bid Rigging in Public Procurement* (2009). Conferido.
- TCU, Referencial de Combate a Fraude e Corrupção (2018), citado no método do catálogo.
- PNCP, Manual de Integração, item 11.17. Conferido.

### B.4 Estudos

- Fazekas, Tóth e King (2013), índice objetivo de risco de corrupção. Conferido.
- FMI, *Working Paper* 2022/094. Conferido.
- Decarolis e Giorgiantonio (2022), *EPJ Data Science*. Conferido.
- Michiles Jr. (UnB), dissertação sobre modelo preditivo com punição prévia. Conferido.
- Velasco et al. (2021), sistema de apoio à detecção de fraude (UFF/MPF). Conferido.
- Imhof, Karagök e Rutz (2018), cartéis. **Só o resumo foi lido.**

### B.5 Projetos de código aberto consultados

| Projeto | Licença | Uso |
| --- | --- | --- |
| Cardinal (Open Contracting Partnership) | MIT | Mínimo de 20 processos do fornecedor heterogêneo; especificação de indicadores |
| Contract Expiration Tracker (cityssm) | MIT | Organização de vencimentos e preparação de nova contratação; ideia de janela, sem código |
| SGCA (devtulio) | MIT | Agenda de vencimentos e alerta de 30 dias em contratos e atas; referência de domínio, sem código |
| Open Contracting Data Standard (OCDS) | Padrão aberto | Vocabulário de `contract.period.endDate` e `dateSigned`; sem migração de modelo |
| Serenata de Amor / Rosie | MIT | Regra da situação irregular na data do gasto |
| Rede CNPJ | MIT | Referência de modelo de grafo |
| socios-brasil | LGPL-3.0 | Só referência de esquema |
| DIGIWHIST | CC BY-NC-SA 4.0 | Só ideias, sem código |

Nenhum código de terceiros foi copiado sem licença compatível (`AGENTS.md`). O código do projeto é licenciado em AGPL-3.0 (DP-06) e o repositório é público, sem dado pessoal (DP-03).

### B.6 Documentos do projeto citados

`CLAUDE.md`, `AGENTS.md`, `REQUIREMENTS.md`, `STEPS.md`, `docs/falsos-positivos.md`, `docs/indicios/` (catálogo, `README.md`, `lacunas.md`, `cge-rj.md`), `docs/doacoes-eleitorais.md`, `docs/superpowers/specs/2026-12-03-prazos-criticos-design.md`, `docs/superpowers/specs/2026-12-03-backfill-vigencia-design.md`, `app/Empresas.php`, `app/Prazos.php`, `app/PncpPublicacao.php`, `tests/provar_prazos.php`, `tools/doerj_contratacoes.py`, `tools/doerj_prazos.py`, `tools/doerj_cron.py`, `tools/receita_vinculos.py`.

## Apêndice C. Glossário

**Próximo passo (Capítulo 30):** documento, local para consulta e possível explicação a conferir, sem conclusão automática.

| Termo | Definição | Capítulo |
| --- | --- | --- |
| Atalho por tarefa | Link que leva à busca, à fila de contratos ou à comparação de órgãos conforme o que se deseja conferir | 2 |
| Benefício fiscal | Redução ou eliminação de tributo prevista em lei ou norma; no painel, é contexto, sem peso no score | 28 |
| BEFIS | Consulta pública das empresas que usufruem benefícios fiscais tributários de ICMS, de caráter não geral, da SEFAZ-RJ | 28 |
| CPPDE | Comissão Permanente de Políticas para o Desenvolvimento Econômico, que delibera sobre pedidos de incentivo depois do parecer da CODIN | 28 |
| Incentivo fiscal | Tratamento tributário especial que pode vir com contrapartidas, como investimento e empregos; no painel, também fica fora do score | 28 |
| Renúncia estimada | Estimativa da planilha da CODIN para o prazo indicado; não é o valor efetivamente deixado de arrecadar | 28 |
| Caminho de verificação | Pergunta de conferência ligada a um benefício, com o que comparar, onde olhar e o que não se pode concluir; não é pontuação nem decisão | 31 |
| Biblioteca de caminhos | Página `/painel/caminhos` com as nove trilhas de conferência; abre pelos cartões e pela base de benefícios | 31 |
| Trilha | Uma das perguntas da biblioteca de caminhos, com passos, fontes e limites | 31 |
| Retorno estruturado | Escolha fechada (ajudou, não se aplica ou já sabia) enviada em um cartão, sem texto livre; lida na área interna | 31 |
| Aditivo | Documento que altera um contrato assinado (prazo, quantidade, condições) | 3 |
| Apostila | Anotação de mudança que não altera o contrato em si, como o reajuste previsto | 3 |
| Área interna | Parte restrita do site, protegida pela senha do servidor, onde se declara falso positivo | 2 |
| As três perguntas | Os três tipos de sinal do score: A, deveria ter sido licitado?; B, quem está por trás?; C, concentrou ou cresceu demais? (o preço é pergunta à parte, sem letra, e fica em aberto) | 13 |
| Ata de registro de preços | Compromisso de preço: o fornecedor se obriga, o Estado compra quando precisar | 3 |
| Cautelar | Decisão provisória, tomada antes do julgamento final (por exemplo, suspender um pagamento); não é condenação | 5 |
| Cache | Resultado já calculado e guardado, para a tela abrir rápido | 6, 13 |
| Banco de Preços em Saúde (BPS) | Base do Ministério da Saúde com compras públicas de medicamento de todo o país e o preço por unidade; referência do preço de medicamento | 9 |
| Participação | Fatia de um fornecedor no valor contratado por uma unidade, em porcentagem | 26 |
| Ponto percentual (p.p.) | Unidade da diferença entre duas porcentagens | 26 |
| CEIS | Cadastro Nacional de Empresas Inidôneas e Suspensas (CGU) | 5, 11 |
| CNEP | Cadastro Nacional de Empresas Punidas, das sanções da Lei 12.846 (CGU) | 5, 11 |
| CNPJ | Número de 14 dígitos de cada estabelecimento de uma empresa | 4 |
| CNPJ aproximado | CNPJ achado por palavras parecidas, sem prova; fica fora do score | 4, 8 |
| CNPJ divergente | CNPJ publicado no Diário com o nome de outra empresa | 7, 14 |
| Coincidência de datas | Evento societário próximo do primeiro contrato ou de uma sanção; fora do score | 17 |
| Catálogo de regras | Lista das regras do painel, cada uma com código, efeito e lugar no código | 27 |
| Código da regra | Etiqueta como EMP-23 que liga o fluxograma ao catálogo | 27 |
| Conferência do topo da fila | Abrir à mão os primeiros casos de um fator novo, em produção, antes de dar o fator por pronto | 16 |
| Contratação direta | Compra sem licitação, por dispensa ou inexigibilidade | 3 |
| Convergência | Sinais de pelo menos duas perguntas diferentes; exigida, com 50 pontos ou mais, para o nível alto (a violação objetiva a dispensa) | 13 |
| CPF mascarado | CPF com só os 6 dígitos centrais visíveis, como a Receita publica | 4 |
| Cron | Agendador de tarefas do servidor | 6 |
| Diário Oficial (DOERJ) | Jornal oficial do Estado do Rio de Janeiro, editado pela Imprensa Oficial | 3, 7 |
| Dispensa | Contratação direta em que a disputa seria possível, mas a lei a dispensa | 3 |
| Emergencial | Dispensa por emergência ou calamidade, de até 1 ano na Lei 14.133 | 3, 15 |
| Ente público | Órgão ou entidade da administração (natureza jurídica começada por 1); fora da fila | 4, 13 |
| Entrada padrão | Canal pelo qual um programa recebe dados de outro, sem arquivo | 6 |
| Escolha do projeto | Regra ou número decidido pelo projeto, sem norma que o imponha | 1 |
| Exposição (de pasta) | Proporção dos contratos de uma pasta com fornecedor que tem indício | 20 |
| Fator | Indício que vale pontos no score | 13 |
| Falso positivo | Indício apontado que, verificado, não se sustenta | 16 |
| Falso negativo | Irregularidade que existe e o painel não aponta | 10, 16 |
| Grafo de relações | Desenho da empresa no centro, ligada a sócios, vinculadas, órgãos, sanções e candidatos | 18 |
| Grau de evidência | Força da fonte que diz que a conduta é irregular (lei a opinião) | 1, 16 |
| Grupo (de fatores) | Fatores da mesma natureza dos quais só o mais grave conta | 13 |
| Hash | Resumo matemático de um dado, do qual não se recupera o original | 2 |
| Indício | Fato conhecido que torna outro mais provável, sem prová-lo | 1, 22 |
| Inexigibilidade | Contratação direta em que a disputa é impossível | 3 |
| Inidoneidade | Sanção que impede contratar com toda a administração | 5 |
| Impedimento | Sanção que impede contratar só com o ente que a aplicou | 5 |
| Licitação | Disputa pública pela qual o Estado escolhe o fornecedor | 3 |
| Linha do tempo societária | Eventos da empresa na Receita junto dos contratos e sanções | 17 |
| MEI | Microempreendedor individual; a razão social contém o nome da pessoa | 8, 21 |
| Modalidade | Tipo de licitação (pregão, concorrência e outras) | 3 |
| Não avaliável | Quando falta o dado para decidir (por exemplo, ano sem limite de dispensa conhecido). Nunca é lido como "limpo" | 14 |
| Natureza jurídica | Código da Receita que diz o tipo de entidade | 4 |
| Órgão | Unidade da administração pública | 3 |
| PAR | Processo administrativo de responsabilização da Lei 12.846 | 5 |
| Painel | Fila de prioridade de empresas e contratos, acessada por link pessoal | 2 |
| Prazos críticos | Tela operacional de vencimentos, vigência não lida e inconsistências, em todas as pastas ou numa pasta escolhida; fora do score | 25 |
| Serviço continuado (texto do objeto) | Serviço que o objeto descreve como continuado ou contínuo; indício de classificação, não classificação jurídica | 25 |
| Obra (texto do objeto) | Objeto que a categoria de texto reconhece como obra; a página não calcula saldo | 25 |
| Inconsistência de data | Fim anterior à assinatura ou ao início, ou publicação no PNCP anterior à assinatura; impede o alerta, não é irregularidade | 25 |
| Pasta | Secretaria de Estado, com o que fica sob ela | 3 |
| PNCP | Portal Nacional de Contratações Públicas | 10 |
| Processo (SEI) | Conjunto de documentos de uma contratação, no Sistema Eletrônico de Informações | 3 |
| Pseudônimo | Troca do nome de pessoa por "Pessoa A" no pacote para IA | 16 |
| Quadro societário | Lista de sócios e administradores de uma empresa | 4 |
| Qualificação | Papel da pessoa no quadro (administrador, diretor, procurador...) | 4 |
| Raiz | Os 8 primeiros dígitos do CNPJ, comuns a matriz e filiais | 4 |
| Score | Soma de pesos de 0 a 100 que ordena a fila | 13 |
| SIGA | Sistema de compras do Estado do Rio de Janeiro (Portal de Compras) | 9 |
| Tipologia | Modo de fraudar descrito no catálogo de indícios (T01 a T24) | 16 |
| Tomada de contas | Procedimento que apura responsabilidade por omissão na prestação de contas ou por dano ao erário | 23 |
| Tomada de contas especial | Tomada de contas instaurada quando a prestação de contas é omitida ou reprovada sem regularização | 23 |
| Validação | Se já se mediu quantas vezes um sinal acerta casos reais | 1, 16 |
| Vigência | Período em que o contrato vale | 3 |
| Vinculada | Autarquia ou fundação ligada a uma secretaria, com CNPJ próprio | 3 |
| Voto do TCE-RJ | Texto em que o relator do Tribunal de Contas explica o que propõe ao colegiado; a ficha mostra os que citam o CNPJ, com a medida lida do trecho | 5 |
| Vínculo | Algo em comum entre duas contratadas na Receita (pessoa, sociedade, endereço, telefone, e-mail) | 18 |
| Violação objetiva | Fato verificável (sanção vigente na empresa; sancionada na assinatura ou emergencial irregular no contrato) que, com 50 pontos ou mais, basta para o nível alto | 13 |

## Apêndice D. Índice remissivo

As referências são por seção, que se mantêm na impressão. Nomes de campo do código aparecem como no programa.

| Entrada | Seções |
| --- | --- |
| ADI 4650 (STF) | 19.1 |
| ADI 6890 (STF) | 15.2, 16.2 |
| `aditivo_apos_fim` | 3.8, 15.3 |
| Aditivo sem número | 3.8 |
| Alcance da sanção | 5.1, 11.2 |
| Amostra pequena (pastas) | 20.1 |
| Ata de registro de preços | 3.7, 14.6 |
| Atraso no PNCP | 10.2, 20.2 |
| Auditoria das regras | 27 |
| CEIS | 5.2, 11 |
| CGE-RJ, estudo dos casos | 5.4, 13.7 |
| CNEP | 5.3, 11 |
| CNPJ, origem da ligação | 4.2 |
| `cnpj_divergente` | 7.3, 9.2, 14.7 |
| Convergência | 13.3, 13.7 |
| Coincidências de datas | 17.3 |
| `concentracao` | 14.6 |
| `concorrente_ligado_contato` | 14.4, 15.7 |
| `concorrente_ligado_dono` | 14.4, 15.7 |
| `condenada_lei_12846` | 5.3, 5.4, 14.1 |
| Consórcio | 4.3, 13.4, 14.2 |
| `contato_mesmo_orgao` | 14.4 |
| Contratação direta | 3.5, 15.2 |
| Coworking e contador | 18.1 |
| CPF completo, tratamento | 11.3, 12.3, 21.3 |
| CPF mascarado | 4.4 |
| Cron diário, ordem | 6.3 |
| Decisões pendentes do usuário | 13.7, 22.3 |
| Dias úteis e feriados | 10.3, 20.2 |
| Dispensa, limites por valor | 3.5 |
| Doações eleitorais | 12, 19 |
| Edição 2023-08 da Receita | 6.5, 8.3, 17.1 |
| `dispensa_em_serie` | 14.6, 15.2 |
| `emergencial_irregular` | 3.5, 15.2 |
| Contrato só no SIGA | 15.6 |
| `empresa_alto`, `empresa_medio` | 13.1, 15.1 |
| Ente público | 4.3, 13.4 |
| `escalada` | 14.6 |
| `ex_servidor` | 14.3 |
| Exposição das pastas | 20.1 |
| Falsos positivos, registro | 16.1, 16.2 |
| Ficha pública | 2.2, 17.4, 18.2, 19.5, 21.2 |
| `fracionamento` | 3.7, 14.6 |
| Grafo de relações | 18.3 |
| Grupos de fatores | 13.2 |
| `heterogeneo` | 14.6 |
| Homônimos | 4.4, 14.3, 16.3, 19.4 |
| Indício e prova | 1.1, 22.1 |
| Indícios A, B, C e D | 19.2 |
| Incidentes de dado pessoal | 21.4 |
| Inteligência artificial, consulta | 2.4, 16.5 |
| Lei 12.846 | 5.4 |
| LGPD | 21 |
| Licitantes perdedores, ausência | 7.3, 9.3, 10.3, 22.2 |
| Linha do tempo societária | 17 |
| Link de acesso | 2.3 |
| Mapa | 2.1, 7.3, 22.2 |
| MEI | 8.3, 21.5 |
| `muitos_aditivos` | 15.3 |
| `prorrogacoes_curtas` | 15.3 |
| Natureza jurídica | 4.3 |
| Níveis de risco | 13.3 |
| `pago_acima` | 15.3 |
| PAR | 5.4 |
| Pesos, tabela completa | Apêndice A |
| Precisão por fator | 13.6 |
| `proposta_unica` | 15.7 |
| PNCP | 10 |
| `prazo_curto` | 10.2, 15.4 |
| Prazos críticos | 2.1, 25 |
| Serviço continuado (texto) | 25 |
| Obra, saldo ausente | 25 |
| Inconsistência de data | 20.2, 25 |
| Atualização da tela (2 min) | 25 |
| Pseudonimização | 16.5 |
| Raiz do CNPJ | 4.1 |
| `recem_aberta` | 14.5 |
| `capital_irrisorio` | 14.5 |
| Receita Federal | 8 |
| `rescindido` | 15.3 |
| "200 não é sucesso" | 6.4 |
| Saída de sócio | 8.3, 17.1 |
| `sancao_anterior`, `sancao_outro_ente`, `sancao_vigente` | 5.6, 14.1 |
| `sancionada_na_assinatura` | 15.1 |
| SEI | 3.3 |
| `servidor`, `servidor_mesmo` | 14.3 |
| SIGA | 9 |
| `situacao` | 14.5 |
| `socio_mesmo_orgao` | 14.4 |
| `socio_sancionado` | 4.3, 14.2 |
| `sucede_sancionada`, `sucessao` | 14.2 |
| Tipologias T01 a T24 | 16.6, Apêndice A |
| Sanção federal em fornecedor | 5.2, 11, 24 |
| Tomada de contas | 23 |
| Tomada de contas especial | 23 |
| TSE | 12 |
| Valor legal do PDF | 2.5, 7.3 |
| `valor_alto`, `valor_medio` | 13.7, 14.7, 15.5 |
| `vigencia_longa` | 15.3 |
| Vínculos | 18.1 |
