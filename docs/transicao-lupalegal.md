# Transição do LupaLegal: de painel de indícios a infraestrutura de trabalho público

**Versão:** 1.6, de 19/12/2026

**Status:** fase 1 publicada em produção; checkout reconciliado e versionado localmente; archify em dia; mecanismo de administração de módulos ainda especificado, não implementado

**Público deste documento:** pessoas e agentes responsáveis pela mudança conceitual, editorial, de arquitetura e de interface

**Escopo:** produto, narrativa, navegação, modularização, validação e implantação

**Regra de confidencialidade:** este documento não reproduz relatos de demonstrações, manifestações, investigações ou casos reais compartilhados reservadamente.

> **Estado que futuras sessões devem preservar:** produção e checkout têm 21 destinos e manual 1.79. A reconciliação de 19/12/2026 foi versionada no commit `4da49cf`, sem deploy, push ou alteração da produção; o HTML do manual local é byte a byte idêntico ao publicado. O archify foi regenerado, está em dia com o código e as cópias públicas da auditoria foram sincronizadas. A suíte Python final passou com 706 testes, 1 ignorado e nenhuma falha. Não regredir a produção.

## 1. Decisão de produto

O LupaLegal deixa de se apresentar principalmente como um painel policialesco de risco e passa a se apresentar como uma **infraestrutura de pesquisa, cruzamento e verificação documental para o serviço público**.

A mudança não elimina o acervo, os cruzamentos, os módulos analíticos ou o trabalho já desenvolvido. Ela altera:

1. a promessa feita ao usuário;
2. a ordem em que as capacidades aparecem;
3. a separação entre funcionamento e visibilidade dos módulos;
4. a forma de medir a utilidade do produto;
5. o cuidado com afirmações automáticas, scores e textos de IA.

### Ideia central

> **Do documento à verificação.**

### Síntese oficial

> **Documentos públicos reunidos para quem precisa entender, conferir e decidir.**
>
> O LupaLegal organiza a informação. O servidor constrói a verificação.

### Texto curto de apresentação

> O LupaLegal.rio organiza atos, contratos, prazos e sanções e mostra a fonte de cada informação. Você confere os documentos e decide o que fazer.

### O fio narrativo do produto

A história não começa com um ranking nem termina com uma pontuação. Ela acompanha o trabalho profissional:

> **Uma demanda chega. O servidor formula a pergunta. Os documentos reconstituem os fatos. As relações ampliam o contexto. A fonte oficial sustenta a conferência. O servidor decide e registra o que encontrou.**

Esse fio deve ser reconhecível em todas as superfícies:

| Momento | Papel do LupaLegal | Papel do servidor |
|---|---|---|
| Começar | Oferecer busca e percursos compreensíveis | Formular a pergunta de trabalho |
| Reunir | Juntar publicações, cadastros, datas e vínculos | Reconhecer o caso e selecionar o que importa |
| Compreender | Organizar cronologia, histórico e relações | Interpretar o contexto e distinguir fato de hipótese |
| Conferir | Exibir origem, cobertura e limites | Abrir a fonte, pedir documentos e verificar |
| Concluir | Guardar trilha e facilitar o registro | Decidir, fundamentar e responder pelo encaminhamento |

O protagonista é o servidor. O documento é a base da narrativa. O sistema é o apoio que reduz o custo de localizar e relacionar informações. Score, grafos e IA entram como recursos auxiliares, nunca como desfecho.

### Apresentação em 30 segundos

> Quando surge uma dúvida sobre uma empresa, um contrato ou uma contratação, o trabalho costuma começar espalhado por Diários Oficiais, cadastros e portais. O LupaLegal reúne essas peças, mostra como se relacionam e devolve cada informação à sua fonte. Assim, o servidor gasta menos tempo procurando documentos e mais tempo entendendo o caso, conferindo os fatos e fundamentando sua decisão.

### O que o produto não promete

- descobrir culpados;
- provar fraude, irregularidade ou dolo;
- substituir autos, publicação oficial ou decisão profissional;
- transformar pontuação em acusação;
- transformar texto de IA em revisão humana;
- oferecer cobertura completa quando a fonte é parcial.

## 2. Princípios inegociáveis

1. **Utilidade antes de suspeita.** A primeira pergunta é qual trabalho o servidor precisa realizar, não quem o sistema pretende acusar.
2. **Fatos antes de pontuações.** Um registro, uma data, uma relação e uma fonte vêm antes de qualquer interpretação automática.
3. **Nenhuma remoção irreversível.** Modularizar não é apagar tabelas, caches, código, histórico ou coletores.
4. **Funcionamento não é o mesmo que visibilidade.** Um módulo pode continuar ativo sem ocupar o menu principal.
5. **Contexto sob demanda.** Grafo, mapa, fluxos, IA e demais recursos aparecem quando respondem à tarefa em curso.
6. **Fonte sempre acessível.** Toda afirmação factual precisa permitir retornar ao documento ou cadastro de origem.
7. **Ausência não é regularidade.** Falta de registro pode significar falta de cobertura, falha ou consulta ainda não feita.
8. **Indícios para verificação, nunca culpa.** A regra de falsos positivos continua valendo para toda mudança.
9. **Revisão humana é ato identificado.** Conferência automática ou segunda opinião de IA não conta como revisão humana.
10. **Casos reais não viram documentação pública por acidente.** A transição usa exemplos fictícios e requisitos genéricos.

## 3. Diagnóstico: o problema não é ter muitos dados

O acervo cruzado tem valor próprio: reduz o trabalho de localizar documentos, reconstruir cronologias, comparar registros e compreender relações. O problema aparece quando cada capacidade técnica vira um destino permanente no menu e quando a linguagem de risco domina a entrada.

O estado anterior apresentava quatro sinais:

- a página pública anunciava triagem e risco antes de explicar o trabalho documental;
- a visão geral abria com filas de risco, score e mapa;
- os 19 destinos eram agrupados por arquitetura de análise, não pela tarefa do usuário;
- módulos maduros, experimentais e narrativos disputavam a mesma atenção.

A consequência pretendida não é “esconder a inteligência do sistema”. É **permitir que o usuário chegue à inteligência por uma pergunta compreensível**.

## 4. Modelo conceitual em quatro camadas

### 4.1 Acervo e proveniência

Inclui coleta, extração, banco, cadastros, vínculos, datas de carga, caches, histórico e links para as fontes. Esta camada permanece preservada e independente da apresentação.

### 4.2 Capacidades modulares

Empresas, contratos, sanções, prazos, PNCP, grafos, mapas, fluxos, score, padrões, relatórios, IA e outros módulos são capacidades ativáveis e desativáveis sem destruição de dados.

### 4.3 Percursos profissionais

Um mesmo acervo serve a diferentes tarefas:

| Trabalho | Pergunta de entrada | Percursos possíveis |
|---|---|---|
| Manifestação ou apuração | O que os documentos mostram sobre este caso? | Busca, empresa, contrato, cronologia, relações, resumo |
| Compras e licitações | O que preciso conferir sobre fornecedor ou contratação? | Cadastro, histórico, sanções, valores, aditivos, PNCP |
| Gestão de contratos | O que vence, mudou ou ficou pendente? | Prazos, histórico, aditivos, publicações, boletim |
| Gestão e acompanhamento | O que mudou no órgão ou no conjunto de fornecedores? | Órgãos, fluxos, mapa, publicações, relatórios |

Esses percursos não exigem perfis rígidos nem controle de acesso por profissão. São maneiras de apresentar o mesmo núcleo.

### 4.3.1 O contraponto da CGE: da demanda ao achado conferido

O relato técnico de Moraes e Cavalcante, **“Grafos de conhecimento e IA generativa no controle interno estadual”**, Revista da CGU, v. 18, n. 34, 2026, DOI `10.36428/revistadacgu.v18i34.1074`, descreve fluxos de trabalho efetivamente operados na CGE-RJ. Ele não representa automaticamente a necessidade de todos os órgãos, mas evita desenhar o LupaLegal para um usuário genérico que apenas “explora dados”.

A principal diferença de prisma é esta:

> **O acervo não é o destino. Ele apoia uma demanda profissional que precisa terminar em conferência, registro e encaminhamento.**

O artigo evidencia cinco demandas que a transição deve reconhecer:

| Demanda observada no fluxo relatado | Consequência para o LupaLegal | Estado nesta transição |
|---|---|---|
| Uma análise pode começar pelo número de um processo e pela seleção de seus documentos | Além de “pesquisar empresa”, planejar o percurso “examinar processo”, com seleção documental, cronologia e cobertura explícita | Futuro; não anunciar como recurso existente |
| Inteligência, auditoria e corregedoria fazem perguntas e qualificações diferentes | Organizar por tarefas, sem impor um único relatório ou uma única severidade para todos | Princípio adotado; perfis específicos ficam para avaliação com usuários |
| Cada alerta precisa apontar o documento e o trecho que o sustenta | Fonte acessível não basta para textos de IA: exigir evidência literal, localizável e conferível, preferencialmente com página | Regra para toda evolução de IA |
| O profissional confirma, rejeita ou declara inconclusivo, e o retorno alimenta a medição | Revisão humana precisa registrar regra/modelo e versão, sem contar inconclusivo como erro ou acerto | Parcial para fatores; pendente para alertas documentais |
| Monitoramento proativo pode gerar repetição e fadiga | Acompanhar só novidades, deduplicar, medir volume e esforço e acompanhar o destino dos alertas | Boletim já existe; desfecho institucional ainda não rastreado |

O artigo também reforça limites que devem permanecer visíveis no produto e em qualquer apresentação institucional:

- viabilidade técnica e volume de uso não demonstram acurácia, efetividade ou ganho de produtividade;
- uma citação anexada pelo modelo não garante que o trecho exista ou sustente a afirmação;
- gravidade atribuída por IA pode variar para o mesmo fato e não deve ser tratada como classificação objetiva;
- vínculos por CPF parcial e nome continuam sendo hipóteses sujeitas a homonímia;
- a data de referência das fontes é necessária para reconstituir o que era conhecido em determinado momento;
- o resultado relevante não é o número de alertas, mas a proporção conferida, o trabalho poupado e o encaminhamento fundamentado.

**Consequência editorial.** O storytelling não deve vender “uma plataforma que encontra fraude” nem “um repositório que tem tudo”. Deve mostrar um expediente concreto: uma demanda chega; o servidor reúne documentos e relações; o sistema ajuda a localizar pontos que merecem leitura; o profissional confere a fonte e registra o resultado. Na primeira fase, essa história cobre somente as capacidades já existentes. Um percurso “examinar processo”, perfis de auditoria/corregedoria e rastreamento de desfecho entram no roteiro somente quando implementados e avaliados. Isto **não reabre a decisão de 16/12/2026 de não fazer IA em lote nos autos do SEI**: análise documental automatizada exigiria decisão nova, requisitos próprios e avaliação de governança.

### 4.3.2 A diferença do LupaLegal: a vida pública da contratação

O comparativo local `dados/estudo/artigo-cge-vs-lupalegal.html`, versão 2, de 17/12/2026, separa fatos do artigo, fatos do código, julgamentos e planos. É uma fonte útil de desenho, mas uma fotografia datada e escrita dentro do próprio projeto; seus estados “pendente” e “publicado” precisam ser conferidos antes de qualquer reutilização.

A leitura combinada do artigo e do comparativo impede duas conclusões equivocadas: que o LupaLegal seja apenas uma versão menor da plataforma da CGE, ou que mais nós e mais fontes signifiquem automaticamente mais utilidade.

> **A plataforma da CGE lê os autos. O LupaLegal reconstitui a vida pública da contratação.**

O núcleo diferenciador já existente é a articulação entre Diário Oficial, contratos, aditivos, prazos, participantes de licitações, sanções, órgãos, municípios e benefícios. A pergunta própria do produto não é “quantas entidades cabem no banco?”, mas:

> **É possível entender o que foi publicado, o que mudou, quem participou e onde conferir, sem reconstruir tudo manualmente?**

Decisões anteriores que esta transição não altera:

- não adotar Neo4j apenas para reproduzir a arquitetura de outra plataforma;
- não fazer IA em lote nos autos do SEI;
- não classificar imagens de rua;
- não atribuir peso por setor econômico;
- não enviar boletins por e-mail;
- não transformar RF-002 (sócio em cinco ou mais empresas) ou RF-003 (rede societária circular) em fator sem avaliação própria;
- não comparar escores de plataformas diferentes como se fossem probabilidades na mesma escala.

O comparativo também registra débitos de governança que não se resolvem com uma interface mais amigável: canal de contestação/correção, política de retenção e declaração da base legal de cada tratamento. Eles ficam no roteiro como trabalho específico de governança, não como texto promocional. Uma narrativa de confiança precisa ser acompanhada pela possibilidade real de corrigir erro e limitar o tratamento.

### 4.4 Apresentação e narrativa

Menu, página pública, visão geral e fichas explicam o trabalho em linguagem profissional, sem antecipar conclusões.

## 5. Navegação por tarefas

A primeira etapa preserva todos os destinos e suas rotas. O checkout tinha 19; a produção já tinha 21, com as duas rotas da ALERJ. O pacote publicado preservou os **21 destinos de produção**. Apenas agrupamento, ordem e textos mudam.

| Grupo | Destinos, em ordem |
|---|---|
| **Pesquisar** | Visão geral, Empresas, Contratos, Contratos da ALERJ, Licitações da ALERJ, Sanções, Órgãos, Mapa |
| **Acompanhar** | Prazos críticos, PNCP, Boletim SIGA, Fluxos, Alertas de contratação |
| **Explorar** | Benefícios fiscais, Emendas, Tomada de contas, Relatórios, Dossiês |
| **Entender** | Como funciona, Manual, Auditoria |

Regras:

- os mesmos grupos e links aparecem no menu largo e no menu móvel;
- os destinos atuais continuam acessíveis;
- os estados `aria-current` continuam funcionando nas fichas;
- nenhum item novo entra apenas porque existe no código;
- o grafo permanece disponível na ficha da empresa e nas exportações já existentes;
- caminhos de verificação continuam acessíveis pelas fichas e pela base de benefícios, sem precisar virar item global.

## 6. Nova visão geral

### 6.1 Abertura

Título:

> **O que você precisa pesquisar hoje?**

Busca existente por empresa, CNPJ ou processo, sem alteração de rota ou logging do termo.

Atalhos:

1. **Partir de uma denúncia ou manifestação** — foca a busca;
2. **Pesquisar fornecedor e histórico** — abre Empresas;
3. **Examinar contratos e aditivos** — abre Contratos;
4. **Acompanhar prazos e publicações** — abre Prazos.

### 6.2 Panorama factual

Os números iniciais respondem “o que existe no acervo avaliado?”, não “quem parece culpado?”.

- empresas avaliadas com CNPJ;
- contratos avaliados;
- empresas com sanção vigente que alcança o Estado;
- datas das fontes e do cálculo.

Score, níveis de risco, filas ranqueadas, fatores mais frequentes e mapa de sedes deixam a abertura. As rotas analíticas permanecem disponíveis.

### 6.3 Perguntas para conferir

Exemplos:

- A sanção valia na data do contrato?
- O contrato foi publicado no PNCP?
- Quais serviços continuados exigem atenção?
- Como a participação dos fornecedores mudou?
- Quais relações societárias aparecem nos registros?

Cada pergunta leva a uma consulta ou filtro existente. Nenhuma resposta textual deve sugerir culpa.

### 6.4 Direção visual: mesa de verificação documental

A referência de interface não é um painel de inteligência artificial nem uma vitrine de módulos. É uma **mesa de trabalho documental**: a pergunta e a busca conduzem; documentos, relações e números apoiam; a fonte fecha o percurso.

Foram consultadas duas referências open-source antes deste refinamento, sem copiar código nem instalar hooks ou dependências no produto:

- [pbakaus/impeccable](https://github.com/pbakaus/impeccable), Apache 2.0, revisão `e27f603ee6259fd7a7bc1429b9006a1bb3f16bca`: modos Operate/Read, redução de carga extrínseca, hierarquia, ritmo, acessibilidade e auditoria mecânica de layout;
- [nextlevelbuilder/ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill), MIT, revisão `babcba7506f82f64221d38b2899698dcd046bced`: pesquisa de padrões para ferramentas densas, navegação por teclado, hierarquia de títulos, foco visível e alvos de toque.

A recomendação genérica do segundo projeto — sidebar, nova paleta, outra fonte e animação de entrada — **não foi adotada**. Ela não corresponde ao shell já estabelecido nem à identidade do LupaLegal.

Na verificação final, o detector usou a versão estável **4.13.16**, que o npm marca como `latest`; a versão 4.13.19 está em `beta` e não foi adotada. A comparação com o CSS anterior encontrou **110 ocorrências antes e 109 depois**. Não surgiu nenhum aviso novo: as duas ocorrências novas são recomendações de tamanho de fonte fora da escala documentada em `DESIGN.md`. Restam seis avisos já existentes e recomendações de escala que não foram convertidas em uma reforma visual fora de escopo. Esse resultado mecânico não prova boa hierarquia, acessibilidade integral nem funcionamento renderizado.

Decisões aplicadas:

1. **Uma ação principal.** A busca tem rótulo visível e continua sendo o único botão primário da abertura.
2. **Quatro escolhas compreensíveis.** Cada atalho explica a tarefa e não depende de ícone, cor ou conhecimento prévio do módulo.
3. **Sequência sem aninhamento.** “Da pergunta à fonte” é uma região da abertura, não um cartão dentro de outro; os números são justificados pela ordem real do percurso.
4. **Sem repetição ornamental.** O bloco final “Um acervo, diferentes trabalhos” sai da Visão geral porque repete destinos já oferecidos pela busca, pelas tarefas, pelas perguntas e pelo menu. Nenhuma rota é removida.
5. **Divulgação progressiva sem JavaScript.** Na prévia pública “Por dentro”, os quatro grupos usam `details`/`summary`; o primeiro começa aberto e os demais podem ser abertos pelo usuário. Os 21 destinos continuam no HTML de produção e acessíveis por teclado e leitor de tela.
6. **Identidade preservada.** Nunito Sans, base Astryx, temas, cores, marca, CSP, impressão e severidade cromática permanecem. Não entram gradiente novo, biblioteca de interface, animação de painel, ícones decorativos ou fonte externa.
7. **Densidade responsiva.** Títulos de ferramenta usam escala estável, espaçamento vem de `--spacing-*`, textos têm medida limitada, alvos interativos permanecem operáveis em telas estreitas e o DOM conserva a ordem visual.

A direção fica registrada também em `PRODUCT.md` e `DESIGN.md`, para que futuras tarefas de interface não reabram a metáfora de “sala de triagem”.

### 6.5 Prévia local e validação

A prévia não usa produção. `npm run dev -- --host 127.0.0.1 --port 7100` serve a cópia `tmp/painel-http` e o banco fictício das provas PHP. O script cria um acesso de teste, mantém o token somente na memória do processo e aceita os argumentos de host e porta repassados pelo ambiente de prévia. `/` abre a Visão geral autenticada; `/entrada` mostra a entrada pública. O servidor deve ser encerrado depois da conferência.

Resultados executados:

- `provar_contratacoes.php`: aprovado;
- `provar_painel_http.php`: 353 verificações aprovadas;
- suíte Python: 667 testes aprovados, 7 ignorados;
- manual, fluxos, auditoria, archify, lint PHP e contraste: aprovados;
- navegador: quatro grupos, 19 destinos, menu móvel, tema claro e impressão conferidos;
- larguras de 375, 768, 1024 e 1440 pixels: nenhuma rolagem horizontal;
- Impeccable estável 4.13.16: nenhum aviso novo na comparação com a base.

A inspeção do navegador foi funcional e por estilos computados. **Não houve captura visual nem prova física de teclado**, porque a superfície do navegador não estava visível para entrada real. Essas duas verificações e a avaliação pelo usuário continuam pendentes antes de publicar.

### 6.6 Publicação e validação em produção — 18/12/2026

A fase 1 foi publicada com um pacote de somente oito arquivos reconciliados: três views, dois CSS, dois SVG e o HTML do manual. Não houve commit, push, envio da árvore inteira ou migração de banco. Antes do envio, os hashes de produção foram comparados novamente com as cópias usadas na reconciliação e não haviam mudado.

- **Backup dos oito arquivos:** `~/doerj-var/backups/transicao-narrativa-20261218-231406.tgz`; SHA-256 `16dc8fb4c7ac94d54de3c4699b85bb71e2821830df84bab7071a9f0d8c033040`.
- **Conteúdo preservado:** as duas rotas da ALERJ, os ajustes remotos de mapa/radar/grafo/fluxos, o resumo de revisões, CADIM/RF-CAD-7, boletim-2 e os capítulos 34/35. A T26 e as dez trilhas do capítulo 31 foram restauradas integralmente. O manual publicado é 1.79.
- **Validação do pacote:** `php -l` nos três PHP antes e depois do envio, parse XML dos dois SVG, ausência de marcadores de conflito e hashes remotos iguais aos arquivos reconciliados.
- **Validação anônima:** `https://lupalegal.rio/`, `https://doerj.rio/`, CSS e SVG responderam 200; `/painel/`, `/painel/dossies`, `/painel/alerj-contratos`, `/painel/alerj-licitacoes`, `/painel/beneficios` e `/painel/manual` responderam 403 sem sessão.
- **Validação autenticada:** Visão geral 200 com quatro grupos, 21 destinos, três cartões factuais e resumo de revisões; manual 1.79 com T26, CADIM e ALERJ; Benefícios e as duas rotas da ALERJ 200; sete dossiês listados. O acesso temporário não foi impresso, foi revogado ao final e a rota voltou a 403.
- **Conferência visual:** a abertura pública renderizada foi capturada e inspecionada. Não houve captura visual autenticada nem prova física de teclado nesta etapa.

A primeira validação autenticada encontrou os sete arquivos no servidor, mas nenhum dossiê na página web. A causa era a ausência da chave `dossies_dir`: o caminho padrão dependia de `HOME`, que não é confiável no processo web. Foi acrescentado somente o caminho explícito `~/doerj-var/dossies` à configuração de produção, sem alterar código, dados ou credenciais. A configuração anterior está em `~/doerj-var/backups/config-antes-dossies-20261218.php`. A repetição da validação confirmou os sete dossiês e a revogação do acesso.

**Estado ao fim da publicação de 18/12:** produção tinha 21 destinos e manual 1.79; o checkout ainda tinha 19 destinos e manual 1.78. A suíte local de 353 verificações PHP e 667 testes Python era a baseline do checkout, não uma prova integral do pacote reconciliado; as provas específicas do pacote e de produção estão listadas acima. A divergência foi tratada localmente em 19/12, conforme a seção seguinte.

### 6.7 Reconciliação local do checkout — 19/12/2026

A etapa de reconciliação foi feita **somente no checkout**, inicialmente sem novo deploy, commit, push, alteração de banco de produção ou publicação de artefatos. Em 19/12, o resultado foi versionado no commit `4da49cf`; a produção não foi regredida nem modificada.

- **Paridade:** checkout e produção têm 21 destinos e manual 1.79. O HTML local foi regenerado e ficou byte a byte idêntico ao publicado. A exceção pública local de `/painel/` foi preservada.
- **Conteúdo incorporado:** as telas, os coletores, as migrações e os testes de Contratos e Licitações da ALERJ; CADIM/RF-CAD-7; boletim-2; cache/exportação; e os passos `doerj_alerj_contratos.py` e `doerj_alerj_licitacoes.py` no cron. `doerj_siga_lances.py` e `doerj_responsabilizacao.py` continuam fora do cron, como na produção.
- **RF-CAD-7:** inidoneidade e proibição vigentes entram em `sancao_vigente`; os demais registros, em `sancao_anterior`; CADIM também alimenta `sancionada_na_assinatura`, `sucede_sancionada`, `sancoesDe` e o selo. Suspensão da ALERJ não impede contrato com o Executivo.
- **Fluxos e auditoria:** 340 regras conferidas com o código; 34 documentos e 88 desenhos; menu com 21 destinos e nenhuma falha.
- **Correção de regressão:** a ficha da empresa não preservava filtro, página e âncora no retorno à lista. O link passou a usar `pn_volta_fila`, como o da ficha do contrato.
- **Provas concluídas:** 618 verificações em `provar_contratacoes.php` e 360 em `provar_painel_http.php`, sem falhas; provas de ALERJ, sancionados, boletim e auditoria aprovadas; seleção Python com 75 testes, 1 ignorado e nenhuma falha; 16 testes de fluxos, auditoria e manual aprovados. Depois da regeneração do archify, a suíte Python final passou com **706 testes, 1 ignorado no Windows e nenhuma falha**.
- **Qualidade complementar:** 13 testes de modelo retroativo, seis autotestes Python, LGPD, vocabulário, 45 pares de contraste WCAG 2.1 AA, 38 verificações de leis, menu, fluxos, PLOA, auditoria PHP, textos PHP e lint aprovados. Pessoal, caminhos, créditos, exportações, downloads HTTP e telas de créditos também passaram.
- **Lote final de contratações e integrações:** concluído com código 0 e sem falhas no log, incluindo lint amplo, cargas, boletim, emendas, sancionados, CNPJ, prazos, HTTP público/interno, PNCP, preço, tomadas, leitura, eventos, acordos, TAC, família, entidade/cargo, pessoal público e recarga. As provas de carga de entidade/cargo e de janela de recarga executaram 2 testes cada, ambas com resultado `OK`.
- **Esquema e instalador:** o banco local descartável aplicou 79 migrações e passou nas consultas de validação. O instalador foi regenerado com essas 79 migrações; uma segunda geração reproduziu o mesmo arquivo, confirmando o resultado determinístico.
- **Manual:** o Apêndice C da versão 1.79 preserva “nove trilhas” para manter a paridade com o HTML publicado, embora o capítulo 31 liste dez, incluindo T26. Corrigir o glossário para “dez” somente numa futura versão 1.80, com regeneração e testes.
- **Archify:** os dois `.archify.json` foram mesclados durante a reconciliação. Depois do commit `4da49cf`, as páginas e a autenticação foram regeneradas sem contornar a trava. O gerador ganhou resolução de `node.CMD` por `shutil.which` e uma prova de regressão; a geração usou o Chrome instalado para o browser-check. `python tools/archify_painel.py --verificar` passou, os 7 testes do archify passaram e `tools/auditoria_painel.py` sincronizou as cópias públicas.
- **Limite da evidência:** os números de 3.043 empresas e 13.886 contratos sem mudança de score são a medição histórica do RF-CAD-7, não uma nova conferência de produção. A leitura autenticada de uma ficha CADIM continua pendente.

## 7. Estrutura editorial das fichas

A evolução conceitual das fichas segue esta sequência:

> **O que sabemos → De onde veio → O que não sabemos → O que conferir ou pedir**

Não é necessário reescrever todas as fichas na primeira etapa. As telas novas e os trechos alterados devem seguir essa ordem, e as demais entram em fases posteriores.

### Vocabulário

| Evitar como apresentação principal | Preferir |
|---|---|
| Empresa suspeita | Empresa consultada |
| Fila de risco | Lista de resultados ou itens para revisão, quando houver critério explícito |
| Empresas em evidência | Resultados da pesquisa |
| Detector de fraude | Pesquisa e verificação documental |
| Alerta de irregularidade | Atualização, divergência ou pendência a conferir |
| A IA concluiu | A ferramenta organizou; falta conferir |
| Nenhum problema encontrado | Nenhum registro encontrado nas bases consultadas |

Não se deve trocar “risco” por um eufemismo mantendo a mesma acusação implícita. Onde o score continuar, sua natureza experimental e seus limites precisam ficar claros.

## 8. Arquitetura de módulos

### 8.1 Dois controles independentes

**Funcionamento**

- `ligado`: rotas, ações e tarefas permitidas;
- `desligado`: rotas e ações bloqueadas, tarefas puladas, dados preservados.

**Apresentação**

- `destaque`: aparece no caminho principal;
- `sob_demanda`: aparece em uma ficha, investigação ou área de exploração;
- `oculto`: não aparece para o usuário comum, mas continua administrável.

Um módulo ligado pode estar oculto. Um módulo desligado nunca deve continuar executando por uma rota alternativa.

### 8.2 Registro central

Criar `app/Modulos.php` como catálogo único de:

- identificador;
- nome;
- pergunta do usuário;
- classificação núcleo/experimental;
- estado padrão;
- dependências;
- rotas do painel e da área interna;
- ações POST;
- etapas de cron;
- fontes e testes relacionados;
- critérios de reativação.

Não duplicar defaults em PHP e Python.

### 8.3 Persistência e administração

Criar `/interno/?p=modulos`, usando a autenticação interna existente.

Persistir em MySQL:

- estado atual, autor e data;
- histórico de alterações, estado anterior, novo estado e justificativa.

Não escrever estados em `config/config.php`: o arquivo contém credenciais e não é mecanismo seguro de escrita concorrente. O cron Python consulta o mesmo estado efetivo por uma entrada PHP que devolve apenas JSON, sem segredos.

### 8.4 Comportamento ao desligar

- item deixa de aparecer;
- rota direta responde 404 genérico;
- POST associado é recusado antes de executar;
- etapa de cron registra que foi pulada;
- dados, caches e histórico não são apagados;
- uma tarefa já em execução não é morta; a próxima é pulada;
- portal público, autenticação, backups, privacidade e auditoria não podem ser desligados.

### 8.5 Dependências

- ativar exige dependências ativas;
- desligar módulo com dependentes mostra todo o impacto e exige confirmação;
- mudanças em cadeia são atômicas e auditadas;
- reativar não exige migração nem recarga destrutiva.

## 9. Disposição recomendada dos módulos

A disposição abaixo não autoriza apagar nada. “Pesquisa” significa fora do caminho principal e sem promessa operacional.

| Capacidade | Disposição inicial |
|---|---|
| Acervo, acesso, privacidade, backups e auditoria | Núcleo permanente |
| Busca, empresas, contratos e cronologia | Destaque |
| Sanções, prazos, PNCP e boletim | Destaque |
| Revisão humana e falsos positivos | Núcleo permanente |
| Grafo e relações | Ligado, sob demanda na ficha |
| Mapas e fluxos | Ligado, sob demanda |
| Benefícios, emendas e tomada de contas | Exploração contextual |
| Score e filas de risco | Pesquisa; fora da abertura |
| Padrões e relatórios derivados | Pesquisa |
| Consulta à IA | Sob demanda, com fontes e pseudonimização |
| Dossiês narrativos de IA | Não apresentar como revisados; exigir revisão humana antes de uso decisório |

A revisão humana hoje acoplada aos fatores do score deve, em fase posterior, aceitar também verificações factuais. Dados antigos permanecem legíveis e não são migrados destrutivamente.

## 10. IA como camada de pesquisa

A IA pode ajudar a consultar o acervo, montar cronologias, localizar relações e preparar resumos. Ela não é autoridade nem revisora humana.

Requisitos:

1. respostas ligadas a documentos identificáveis;
2. distinção entre fato, inferência e sugestão de consulta;
3. datas de carga e limites de cobertura;
4. pseudonimização antes de qualquer envio externo;
5. nenhum CPF completo;
6. nenhuma publicação de dossiê nominal sem revisão humana;
7. possibilidade de desligar rotas, POST e cron independentemente;
8. logs sem conteúdo sensível desnecessário.

## 11. Método de desenvolvimento orientado por casos

Perguntar como o sistema poderia ter ajudado em um caso anterior é útil para descobrir fontes e capacidades. Não basta para provar detecção antecipada.

Protocolo:

1. fixar uma data anterior à divulgação pública do caso;
2. limitar a consulta aos dados disponíveis naquela data;
3. registrar sinais e perguntas sem ajustar o resultado ao desfecho;
4. executar a regra no universo inteiro correspondente;
5. medir quantos casos seriam sinalizados e o esforço de conferência;
6. separar “ajudaria a investigar” de “teria detectado antes”;
7. reservar casos não usados no desenho para teste posterior;
8. complementar com avaliação prospectiva e tarefas reais de usuários.

Nenhum relato reservado deve ser copiado para este documento, para testes ou para fixtures.

## 12. Fases de execução

### Fase 0 — estabilização

- reconciliação de código e artefatos principais concluída localmente em 19/12/2026 e versionada no commit `4da49cf`; archify regenerado e em dia;
- antes de qualquer publicação futura, comparar novamente produção e checkout e fazer backup;
- inventariar rotas, POST, crons e diferenças de produção;
- rodar a suíte atual antes de publicar; a referência local atual é de 706 testes, 1 ignorado e nenhuma falha.

### Fase 1 — narrativa e navegação

- atualizar página pública, cabeçalho, visão geral e agrupamento do menu;
- preservar todas as rotas existentes — 21 em produção e no checkout reconciliado, incluindo as duas da ALERJ;
- atualizar testes, manual e documentação viva;
- não alterar score, fatores, pesos, fontes ou regras de casamento.

### Fase 2 — mecanismo modular

- criar catálogo, persistência e administração;
- instalar guards em menu, rotas, POST e cron;
- implantar inicialmente com todos os módulos no estado atual;
- provar paridade antes de mudar qualquer estado.

### Fase 3 — percursos de trabalho

- evoluir a visão geral para mesa de trabalho;
- apresentar módulos contextualmente;
- separar revisão factual da revisão de fatores do score;
- padronizar as fichas na sequência editorial definida.

### Fase 4 — avaliação com usuários

- realizar tarefas com profissionais, não apenas demonstrar telas;
- medir tempo, necessidade de ajuda, chegada à fonte, erros e abandono;
- registrar pedidos por capacidade, sem transformar cada pedido em item global de menu.

### Fase 5 — reativação por evidência

Nenhum módulo experimental volta ao destaque apenas porque está pronto tecnicamente. É necessário demonstrar utilidade, custo de conferência e proteção contra falsos positivos.

## 13. Arquivos envolvidos

### Primeira entrega

- `app/Views/painel/entrada.php`: narrativa pública;
- `app/Views/painel/geral.php`: abertura e tarefas;
- `app/Views/painel/_layout.php`: grupos e textos compartilhados;
- `tests/provar_menu_painel.php`: ordem, grupos e estados ativos;
- `tests/provar_painel_http.php`: conteúdo da visão geral;
- `public/assets/manual/cap02-menu.svg`: ilustração dos novos grupos;
- `docs/manual-painel.md`: versão, apresentação, capítulo 2 e tabela de telas;
- `app/dados/manual-painel.html`: gerado, nunca editado manualmente;
- `README.md`, `REQUIREMENTS.md`, `ARCHITECTURE.md` e `STEPS.md`: estado real;
- este documento.

### Refinamento de interface

- `app/Views/painel/geral.php`: rótulo da busca, tarefas explicadas e percurso sem cartão aninhado;
- `app/Views/painel/entrada.php`: grupos expansíveis da prévia pública, sem JavaScript;
- `public/assets/css/painel.css`: hierarquia, responsividade e impressão da Visão geral;
- `public/assets/css/lupa.css`: índice público expansível, foco e responsividade;
- `tests/provar_painel_http.php`: regressões de conteúdo e preservação dos destinos;
- `package.json` e `scripts/preview.mjs`: comando de prévia, argumentos e preparação do acesso fictício;
- `scripts/preview-router.php`: roteamento isolado da cópia de teste;
- `PRODUCT.md` e `DESIGN.md`: princípios e direção visual da mesa de verificação documental;
- `docs/transicao-lupalegal.md`: referências, alternativas e decisões desta etapa.

### Etapas posteriores

- `app/Modulos.php`;
- migração para estados e histórico;
- `public/painel/index.php`;
- `public/interno/index.php`;
- `tools/doerj_cron.py`;
- `config/config.exemplo.php`, somente se houver configuração não secreta necessária;
- testes de módulos, HTTP, cron, instalador e manual.

## 14. Critérios de aceite

### Narrativa e navegação

- a página pública apresenta pesquisa e verificação antes de risco;
- a visão geral não abre com score, filas de risco ou mapa de sedes;
- todos os destinos existentes continuam presentes nos dois menus — 21 em produção;
- os grupos são Pesquisar, Acompanhar, Explorar e Entender;
- busca, filtros, links, fichas e retorno de fila continuam funcionando;
- nenhuma rota é apagada;
- score, pesos, fatores e regras de casamento não mudam;
- manual e HTML gerado ficam em dia;
- não aparecem os relatos reservados.

### Módulos, quando implementados

- configuração legada toda ligada mantém o comportamento;
- desligar afeta menu, rota, POST e cron;
- reativar restaura o acesso sem migração;
- dependências inválidas são recusadas;
- CSRF, autenticação, auditoria e PRG são testados;
- núcleo e backups continuam;
- instalador reproduz o esquema.

## 15. Publicação e reversão

A produção já apresentou divergências de branch e envios seletivos. Antes de publicar:

1. comparar arquivos reais de produção com o checkout;
2. preservar alterações de outras entregas;
3. fazer backup dos arquivos afetados;
4. não enviar a árvore inteira a partir de branch não reconciliada;
5. conferir hashes, sintaxe e testes;
6. verificar página pública, painel autenticado e ausência de sessão;
7. registrar o que foi publicado e o que ficou apenas local.

A primeira entrega foi publicada e validada em 18/12/2026, conforme a seção 6.6. A reversão editorial é a restauração dos oito arquivos de `~/doerj-var/backups/transicao-narrativa-20261218-231406.tgz`. Não houve migração de banco. Se for necessário reverter também a correção operacional dos dossiês, restaurar separadamente `~/doerj-var/backups/config-antes-dossies-20261218.php`; essa reversão faz a lista web voltar a ficar vazia e não deve ser tratada como parte obrigatória do rollback editorial.

## 16. O que não fazer

- apagar score, grafos, IA, mapas ou tabelas por decisão estética;
- criar uma nova framework ou reescrever o portal;
- colocar um chat como página inicial sem tarefas e fontes;
- renomear risco sem mudar a afirmação subjacente;
- usar relatos reservados como exemplos públicos;
- validar score apenas com casos cuja resposta já era conhecida;
- declarar revisão humana quando houve apenas conferência por IA;
- publicar mudança de peso, fator ou limiar nesta transição editorial;
- medir sucesso por quantidade de módulos ou elogios ao volume de dados.

## 17. Resultado esperado

O LupaLegal continua tecnicamente rico, mas passa a ser apresentado por aquilo que o servidor precisa fazer. O usuário começa com uma pergunta, encontra documentos, percebe relações, confere fontes e registra seu trabalho. O sistema oferece memória e método; o julgamento permanece humano.
