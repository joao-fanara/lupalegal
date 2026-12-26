# REQUIREMENTS.md — Portal de Normas DOERJ

## Movimento informativo no painel — candidato 26/12/2026

A Visão geral e ficha de órgão devem revelar brevemente o percurso, cartões, radar e barras existentes. O número, a escala, a tabela equivalente e a fonte permanecem exatos; não há contagem animada nem indicador novo. Os rótulos de “Para a triagem” devem ser laranja e mais fortes que os valores, com separação discreta no celular; a cor editorial é igual para todos os rótulos e não é classificação de risco. A leitura deve funcionar com JavaScript desligado, movimento reduzido e impressão. Status: proposta em branch de teste, sem instalação. Sem IA ou dependências externas.


## Mesa documental B — 25/12/2026 (reconstrução local, não publicada)

- **RF-UXE-1:** ícone e rótulo acessíveis, método sob demanda; limites materiais permanecem visíveis.
- **RF-UXE-2:** Leitura do caso apresenta fatos, fontes/data, raridade com denominador e Próximo passo na coluna principal, documentos e links existentes na lateral; empilha em telas pequenas e impressão.
- **RNF-UXE-1:** preservar aviso, método, roteiro, fonte, ausência, privacidade, acesso e score; não inventar consulta, dado ou relação.
- **RNF-UXE-2:** ressalva material visível junto ao sinal/fator, distinção de famílias, base vazia não aferível, foco em âncoras de seção, fontes com nomes acessíveis e IA citando anotação já aberta; minutas somente se emitidas.
- **Aceite:** fixtures fictícias, PHP, manual gerado, contraste, navegação sem JS e impressão. CI e revisão independente antes de publicar.
- **Fase futura:** dashboard, grafos, gráficos, modo guiado opcional, testes com auditores. Sem novo workflow ou parecer automático nesta fase.


## Modo sombra das cláusulas de habilitação — 24/12/2026 · pronto, não implantado

- **RS-1.** Comparar a referência experimental e um revisor externo no mesmo edital público, sem mudar alerta, score, banco, cron ou tela.
- **RS-2.** Só vale citação literal e única, no documento e na página indicados. Qualquer falha vai para conferência humana.
- **RS-3.** O candidato só mantém alerta da referência; nunca cria. Nada é chamado de irregularidade.
- **RS-4.** Desligado por padrão, com interruptor, tetos de tamanho e saída privada fora do site.
- **RS-5.** O conjunto humano reservado fica fora, por lista de resumos que não revela os nomes.
- **Fora de escopo:** chamar modelo por API, baixar edital, agendar execução e publicar resultado.

## Transição do LupaLegal: narrativa, tarefas e módulos — 18/12/2026

Guia completo em [Transição do LupaLegal](docs/transicao-lupalegal.md). **Status da primeira fase: publicada em produção em 18/12/2026.** Nenhuma rota, tabela, coleta, funcionalidade, regra de casamento, fator, peso, limiar ou fonte foi removida ou alterada. A produção tem **21 destinos e manual 1.79**. Em 19/12/2026, este checkout foi reconciliado localmente com esses **21 destinos e o manual 1.79**, sem deploy, push ou alteração da produção; a reconciliação foi depois versionada no commit `4da49cf`. O HTML do manual local ficou byte a byte idêntico ao publicado. O archify foi regenerado sobre o código então commitado e a auditoria foi sincronizada. A correção da recarga foi versionada em `069ab12`, o archify e a auditoria foram regenerados em `b38d6cf`, e o deploy seletivo dos dois scripts foi validado em produção em 19/12/2026. O quality gate local passou com **714 testes, 1 ignorado e nenhuma falha**; o CI `Qualidade` `50502560521` também passou em Linux/Python 3.9. Autotestes e ensaio no servidor foram verdes, sem recarga real. Revisão externa e retomada controlada continuam pendentes.

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-TR-1 | P0 | Apresentar o produto como infraestrutura de pesquisa, cruzamento e verificação documental da vida pública das contratações, com o servidor como protagonista e a fonte oficial como fecho. | Entrada e Visão geral usam “Do documento à verificação”; a abertura não apresenta score, ranking, filas de risco, fatores frequentes ou mapa de sedes. | publicado e validado em produção |
| RF-TR-2 | P0 | Reorganizar todos os destinos existentes em Pesquisar, Acompanhar, Explorar e Entender, sem mudar URLs nem estados ativos. Produção e checkout incluem as duas rotas da ALERJ. | Os dois menus têm os quatro grupos e os 21 destinos; hashes, sintaxe e testes autenticados verdes. | publicado e validado em produção; checkout reconciliado localmente em 19/12/2026 |
| RF-TR-3 | P0 | Preservar acervo, grafos, mapas, fluxos, IA, score, relatórios e histórico; reorganização editorial não é exclusão de módulo. | Todas as rotas anteriores continuam registradas e acessíveis com sessão; nenhuma migração destrutiva. | publicado e validado em produção |
| RF-TR-4 | P1 | Criar posteriormente administração de módulos com funcionamento e apresentação independentes, persistência auditada e proteção de dependências. | Desligar afeta menu, rota, POST e próxima execução de cron; religar não exige carga nem migração; dados permanecem. | especificado, não implementado |
| RF-TR-5 | P1 | Reconhecer o fluxo institucional demanda → processo/documentos → conferência → retorno → desfecho, evidenciado pelo relato da CGE-RJ, sem prometer capacidade inexistente. | Requisitos próprios antes de análise documental; retorno confirmado/rejeitado/inconclusivo e rastreio de desfecho quando houver alertas documentais. | futuro; não reabre a decisão de não usar IA em lote no SEI |
| RF-TR-6 | P1 | Tratar canal de contestação/correção, retenção e base legal por tratamento como governança necessária, não como texto promocional. | Política, responsáveis, prazos, registros e testes definidos em entrega própria. | pendente |
| RF-TR-7 | P1 | Aplicar hierarquia de ferramenta de trabalho e divulgação progressiva sem retirar conteúdo: uma ação principal, quatro tarefas compreensíveis, percurso sem cartões aninhados e grupos da prévia pública expansíveis sem JavaScript. | Busca tem rótulo visível; os quatro atalhos explicam seu uso; os 21 destinos permanecem no HTML de produção; não há bloco redundante ao final da Visão geral; testes de conteúdo, responsividade, teclado e contraste verdes. | publicado; conteúdo, responsividade, contraste, impressão e captura pública validados; falta prova física de teclado e captura autenticada |

## Recarga histórica do IOERJ — 19/12/2026

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-REC-1 | P0 | Somente falha exclusivamente auxiliar pode ser tolerada pela recarga histórica, e apenas quando a Parte I do Poder Executivo está disponível; falha principal, de listagem, código desconhecido ou ausência da Parte I continua obrigatória. O cron diário permanece inalterado. | O downloader devolve 0/1/2; testes cobrem 11/02/2016 e o dia seguinte, ausência e falha parcial de Parte I, dia sem edição, preservação de `incidentes`, CLI real em subprocesso, listagem e rejeição da saída 2 pelo cron; revisão independente, archify, suíte completa e CI verdes antes da publicação. | publicado e validado em produção em 19/12/2026; recarga real ainda não executada |
| RF-REC-2 | P0 | Retomar a recarga real de 2015–2026 a partir de 11/02/2016, conferir seu término, o caso de 2024 e a nova medição dos sinais. | Revisão do código publicado, execução acompanhada, estado final concluído, incidentes avaliados e nova medição registrada. | código publicado; recarga histórica, revisão de incidentes e nova medição pendentes de autorização operacional específica |
| RF-REC-3 | P0 | Separar matérias quando o `Id:` da terceira coluna é seguido, na ordem do PDF, por conteúdo novo nas colunas anteriores e por outro `Id:` nelas. Preservar a ordem geométrica nas demais páginas e não perder nenhum identificador publicado. | Regressão sintética falha antes da correção; PDF real de 23/05/2024 separa SETD 42 (`2567912`), SEIOP 651 (`2568101`) e EMOP 1.220 (`2567946`), preservando 241 IDs; o caso original de 27/11/2024 separa GSI/DGAF 18 (`2610099`) e SEIOP 806 (`2610170`), preservando 236 IDs; recargas descartáveis de 11–12/02/2016, 15/01/2024, 23/05/2024 e 27/11/2024 íntegras; suíte, autotestes e CI verdes. | publicado e validado em produção em 19/12/2026 (`58f48a4`, CI `50524201761`); nenhuma recarga no banco de produção |
| RF-REC-4 | P0 | Na recarga histórica, a edição de mesmo dia/caderno já cadastrada só pode ser associada pelo par GUID oficial × sequência; divergência, colisão ou GUID ausente interrompe o lote antes de qualquer escrita, sem sobrescrever o GUID existente e sem alterar o cron diário. | MySQL local descartável com fixtures sintéticas: duas Parte I de 15/01/2024 em ordem trocada, colisão de GUID entre edições, GUID ausente na ficha e no legado, atualização coerente preservando o GUID, inserção de sequência nova e opção entregue só pela recarga histórica; fluxo integrado da recarga confirma as recusas com checkpoint e banco intactos; suíte, autotestes e Archify verdes. | integrado e validado localmente em 21/12/2026 no worktree `t26-integracao-recarga`; não publicado; recarga real não executada |
| RF-REC-5 | P0 | Retomar sem repetir dias já concluídos, refazer derivados do mês interrompido, substituir o checkpoint atomicamente e não reiniciar com estado inválido. Cada tentativa deve usar arquivos novos e só aceitar a Parte I recém-baixada com data, GUID, URL, tamanho, assinatura PDF e SHA-256 coerentes. Listagem ambígua não pode virar dia sem edição: o modo estrito exige resposta esperada e, para ausência, calendário oficial em cópia conferida por SHA-256. | 43 testes focados e 13 casos novos verdes; fluxo integrado em MySQL descartável confirma caminho aceito e retomada de mês; antes da regeneração, a suíte de 727 acusou os dois checks esperados de Archify e foi verde depois dos comandos oficiais; suíte integrada final com 740 testes e cópias públicas da auditoria sincronizadas. | integrado e validado localmente em 21/12/2026 no worktree `t26-integracao-recarga`; não publicado; recarga real não executada |
| RF-REC-6 | P0 | Manter uma trava exclusiva durante toda a recarga histórica, impedindo que outra recarga histórica na mesma pasta de trabalho intercale dias ou etapas, sem alterar o cron diário. | `recarga.lock` com trava do sistema operacional é mantido por todo `Recarga.tudo()`; duas recargas simultâneas no MySQL descartável mostram que a segunda recebe `RecargaEmAndamento` sem baixar, derivar ou alterar estado/banco, enquanto a primeira conclui; trava entre dois processos e liberação após exceção verdes; `tools/doerj_cron.py` sem diff e seus testes verdes. | integrado e validado localmente em 21/12/2026 no worktree `t26-recarga-transacional`, Windows; ramo POSIX/CI Linux não executado; não publicado |
| RF-REC-7 | P0 | Validar GUID e gravar todos os JSONLs de um dia na mesma transação, sem commit intermediário; falha em qualquer arquivo deve reverter o dia inteiro. | Um único `carregar_historico()` usa uma conexão e um `commit` com `SELECT … FOR UPDATE`; gatilho MySQL força falha no segundo arquivo depois da escrita do primeiro e o snapshot anterior fica intacto; retirado o gatilho, duas tentativas seguidas atualizam os dois arquivos e mantêm exatamente duas linhas em `edicoes`, `atos` e `ato_corpo`; conflitos de GUID existentes seguem recusados; suíte completa verde. | integrado e validado localmente em 21/12/2026 no worktree `t26-recarga-transacional`; não publicado; recarga real não executada |
| RF-REC-8 | P0 | Edição baixada que não rende matéria não passa por sucesso: vira incidente no estado e a recarga termina com código 3. | `test_edicao_sem_materia_vira_incidente_e_nao_sucesso_calado` | provado localmente em 22/12/2026; não publicado |
| RF-REC-9 | P0 | Recarregar por mês, com imagem anterior e reversão que desfaz só a recarga e preserva, ato a ato, o que foi gravado ou conferido depois. | `tests/test_doerj_lote.py` e ensaio no backup restaurado | provado localmente em 22/12/2026; não publicado |
| RF-REC-10 | P0 | Parar no fim de um mês escolhido e reter datas sem identidade decidida, registrando-as como incidente. | `test_lote_para_no_fim_do_mes_e_continua_dali` e `test_data_retida_nao_e_processada_e_fica_como_incidente` | provado localmente em 22/12/2026; não publicado |

## Fontes da CGE-RJ — 16/12/2026 · desejado, sem alteração em produção

Contrato e critérios por fonte em [Fontes da CGE-RJ](docs/fontes-cge-rj.md). Decisões do usuário de 16/12.

- **RF-CGE-1 · alta, pendente.** Hoje o nome do Diário pode gerar 25 ou 12 pontos. Separar a pista nominal interna da
  evidência funcional. Exigir seis dígitos centrais e primeiro e último nome, sem colisão, e conferir órgão e período.
  Integração de pessoal bloqueada até validar a fonte. Avaliar a retirada de pontos por nome independentemente dela.
- **RF-CGE-2 · alta, parcial.** Já há candidaturas no fluxo de doações. Avaliar também sócio candidato sem contrato
  localizado e com contrato estadual, sem dupla contagem e sem carregar partido ou raça/cor. Depois, lista PJ da PGE-RJ.
- **RF-CGE-3 · média, pendente.** PGFN, leniência, PEP, CEPIM e inidôneos do TCU como contexto rastreável na ficha.
  CEPIM só para entidades sem fins lucrativos e fora do score. Separar ausência de registro, falha e falta de cobertura.
- **RF-CGE-4 · alta, implementado em 17/12 (migração 072, `Empresas::marcarConferencia`, `precisaoPorFator`, `/interno/?p=precisao`), aguardando publicação (a partir da seção 5.3 do artigo).** Precisão medida por fator. Hoje
  `risco_revisao` (044) só guarda a marcação negativa, e sem os acertos não há denominador. A revisão passa a ter três
  estados: confirmado, rejeitado e inconclusivo (falta documento para conferir, não conta contra a regra), com a
  versão da regra que vigorava. Amostra aleatória com semente fixa, independente da ordem da fila, para a conferência.
  O painel mostra a precisão por fator e por versão, com n e intervalo. Precisão medida é condição para rever pesos
  (RNF-CGE); a marcação de falso positivo continua tirando o fator do score daquele alvo, e nada é apagado.
- **RF-CGE-5 · média, implementado em 17/12 (conferir os primeiros boletins em produção antes de dar por pronto), a partir da seção 5.3 do artigo.** Boletim diário dos contratos SIGA novos, no
  painel, só com regras fixas e sem IA: concentração do valor do dia em um único fornecedor; mesmo fornecedor e mesmo
  órgão várias vezes no mesmo dia; preço acima da mediana do Estado só depois de conferir a unidade de fornecimento
  (falso positivo relatado pela CGE). Um boletim por dia, com histórico; execução que falha não apaga o anterior.
  Contrato que já chega cancelado ou rejeitado fica fora da conta e das regras (`boletim-3`, 21/12).
  Sem envio por e-mail (decisão de 16/12). Fato novo separado de reaparição e de simples recarga, para evitar fadiga.
- **RNF-CGE · alta, obrigatório na implementação.** Preservar privacidade, corte histórico, revisão humana e última
  carga íntegra. Testar que contexto não altera fila ou score. Nenhum peso novo decidido. Exigir testes, medição,
  conferência do topo em produção, aprovação e manual atualizado antes de ativar mudança de pontuação.

## Caminhos de verificação de benefícios fiscais — 15/12/2026

O painel já mostra os benefícios fiscais e incentivos, mas quem usa nem sempre sabe qual pergunta fazer
depois. Esta entrega acrescenta **caminhos de verificação**: uma biblioteca de trilhas e cartões
contextuais que mostram um fato do registro, uma pergunta, onde olhar, o que conferir e o que aquilo
não prova. O painel oferece método e fontes; não afirma ilícito, não classifica risco e não cria fator
de score.

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-CAM-1 | P0 | Criar `/painel/caminhos`, com sessão válida, com a biblioteca das trilhas de verificação ligadas a benefícios fiscais e incentivos. Cada trilha traz o que comparar, o que conferir, as fontes e o que não se pode concluir. | Rota exige sessão; a página mostra todas as trilhas catalogadas; teste HTTP e manual. | publicado em produção em 15/12/2026 |
| RF-CAM-2 | P0 | A base `/painel/beneficios` oferece uma lista expansível de caminhos e um link para a biblioteca, sem transformar a lista em acusação. | Teste HTTP encontra a lista, o link e o aviso de contexto; a tela continua de leitura. | publicado em produção em 15/12/2026; lista expansível publicada em 15/12/2026 |
| RF-CAM-3 | P0 | A ficha da empresa mostra, em "O que conferir agora?", cartões gerados a partir dos dados daquela raiz; a ficha do contrato mostra o caminho de benefício da empresa contratada. Cada cartão tem fato que o acionou, o que conferir, o que não prova, fonte e links. | Teste HTTP com dados fictícios encontra cartões nos dois lugares e nenhum texto de conclusão. | publicado em produção em 15/12/2026 |
| RF-CAM-4 | P0 | As regras dos cartões são determinísticas: contrato ou licitação no período de fruição da SEFAZ, sanção no período, outra raiz ligada com benefício, evento societário próximo ao início do benefício ou ao primeiro contrato, e município da CPPDE diferente do município da matriz. Quando a fonte não tem vigência, o cartão não infere datas. | Teste unitário de cada regra com dados fictícios, incluindo ausência de datas e dado ambíguo. | publicado em produção em 15/12/2026 |
| RF-CAM-5 | P0 | A lista de caminhos é acessível: cada trilha é um `details`/`summary`; sem JavaScript todas as linhas ficam abertas e legíveis; com JavaScript a lista vira um índice compacto, cada linha abre ao clique e a âncora reabre a trilha; foco visível, título com heading, e impressão com todas as trilhas abertas escondendo só o retorno e o roteiro. | Teste estático de HTML/CSS/JS e conferência com leitor de tela e teclado. | publicado em produção em 15/12/2026; ajustado e publicado em 15/12/2026 |
| RF-CAM-6 | P0 | O bloco oferece um roteiro copiável e imprimível com os caminhos aplicáveis, as perguntas, os limites e as fontes; o botão de copiar usa o mecanismo progressivo existente e não aparece sem JavaScript. | Teste HTTP confere o texto e o botão; o roteiro não contém nome de pessoa nem CPF. | publicado em produção em 15/12/2026 |
| RF-CAM-7 | P1 | Cada cartão ou trilha aceita retorno estruturado (ajudou / não se aplica / já sabia), sem texto livre, com CSRF e sessão. O retorno é gravado em `caminho_feedback` e pode ser consultado na área interna em `/interno/?p=retornos-caminhos`. | Teste HTTP: POST válido grava e volta com aviso; CSRF errado ou caminho inventado é recusado; página interna lista contagem e registros recentes. | publicado em produção em 15/12/2026 |
| RF-CAM-8 | P0 | Atualizar manual, fluxos, auditoria, archify, instalador e CI: a nova rota aparece no manual; as regras aparecem em `docs/fluxos`; a cobertura classifica as novas chamadas; o manual sobe de versão e o HTML é regenerado; os testes cobrem termos proibidos, acessibilidade e ausência de efeito no score. | `tests/test_manual_painel.py`, `tests/test_fluxos.py`, `tests/provar_caminhos.php`, `tests/provar_painel_http.php`, `tools/auditoria_painel.py --verificar`, `tools/archify_painel.py --verificar` e CI verdes. | publicado em produção em 15/12/2026 |
| RF-CAM-9 | P1 | A ficha da empresa mostra o cartão BEN-DOA-01 ("Doação a eleito antes do benefício", uso restrito) quando a própria empresa, sócio que já era sócio ou o eleito sócio doou a candidato eleito (governador, vice, deputado, senador) até a data R do benefício (a mais antiga entre o início na SEFAZ e o protocolo deferido na CPPDE) e R está dentro do mandato. Contexto: sócio que entrou entre a eleição e R; mesmo doador em outra raiz com benefício. Texto só com ano, cargo e tipo, sem nome nem CPF. Fora do score. | `tests/provar_caminhos.php` (casos fictícios de gatilho, de não gatilho, de C1, do mesmo doador, de texto e de vocabulário) e `tests/provar_painel_http.php`. | publicado em produção em 18/12/2026 |
| RF-CAM-10 | P1 | `/painel/beneficios` aceita `doacao=1` (caixa com rótulo, sem JavaScript): nas duas abas, só as raízes que disparam o gatilho do RF-CAM-9; o filtro segue nas abas, na paginação e na contagem, com aviso de que o recorte aponta onde conferir, não conduta. | `tests/provar_painel_http.php` (com e sem o filtro; sem sessão, 403). | publicado em produção em 18/12/2026 |

Critério de aceitação geral: `Empresas::PESOS`, `PESOS_CONTRATO`, fatores, limiares, perguntas, regras de
casamento, score e a ficha pública `/empresas/...` ficam iguais. Os caminhos são contexto para conferência,
não pontuação nem acusação. Cartões públicos não mostram nome de pessoa física nem CPF; a trilha de dados
restritos só aparece na biblioteca como alerta de escopo e não é gerada automaticamente.

Fora do escopo desta entrega: classificar condutas, gerar parecer jurídico, criar gabarito de ilícito,
novo fator de score, ranking de suspeita, texto livre de retorno ou coleta de dados pessoais adicionais.

## Benefícios fiscais e incentivos de empresas (SEFAZ-RJ e CODIN) — 14/12/2026

Base consultável de benefícios fiscais tributários de ICMS (SEFAZ-RJ, consulta pública BEFIS) e de pedidos e
decisões de incentivo da CPPDE (CODIN), **fora do score**. O objetivo é que a informação apareça na ficha da
empresa e no grafo, com a fonte, a data da carga e o caminho de ligação ao CNPJ. As duas fontes são públicas e
de pessoa jurídica; nenhum CPF entra. O pedido do usuário é de 14/12/2026. **Publicado em produção em 15/12/2026.**

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-BEN-1 | P0 | `tools/sefaz_beneficios.py` lê a consulta pública da SEFAZ-RJ (BEFIS), por CNPJ de estabelecimento, e grava `beneficio_fiscal` (norma, tipos, datas, processo, status, `presente`). A carga é idempotente e não apaga o que sumiu da última fotografia. | Teste de parser e de carga em MySQL descartável: CNPJ de 14 dígitos, norma/tipos/datas normalizados, registro sem CNPJ descartado, reload sem duplicar e linha ausente com `presente = 0`; `--autoteste` verde. | publicado em 15/12/2026 |
| RF-BEN-2 | P0 | `tools/codin_cppde.py` lê a planilha pública da CPPDE (CODIN), preserva texto quando o valor não é numérico e grava `beneficio_cppde`. Sem CNPJ na planilha, liga à raiz pelo processo SEI da SEFAZ, depois pelo nome exato na SEFAZ e, por último, por nome já confirmado na Receita; nome ou processo ambíguo fica sem ligação. | Teste de parser das abas e de carga: sete notas de rodapé ignoradas, valores "CRÉDITO ICMS, EM TESE, NULA" e "NÃO INFORMADO" preservados, ligações por processo/nome/Receita e duas linhas sem ligação; reload sem duplicar. | publicado em 15/12/2026 |
| RF-BEN-3 | P0 | A ficha restrita da empresa mostra, na etapa das fontes, os benefícios da SEFAZ-RJ e os pedidos/decisões da CPPDE da raiz, com a data da carga, a origem da ligação e a ressalva de que não é indício de irregularidade nem fator de score. Uma empresa que só está nas bases de benefícios abre a ficha. | `provar_painel_http.php`: empresa fictícia só de benefícios abre com 200, mostra as duas tabelas, valores, resultado e aviso; sem as linhas volta a 404. | publicado em 15/12/2026 |
| RF-BEN-4 | P0 | O grafo da ficha ganha nó de benefício/incentivo conforme a fonte: benefício da SEFAZ vira nó; pedido da CPPDE com resultado exatamente "deferido" é anexado ao nó do mesmo processo ou vira nó próprio; indeferido e baixado em diligência ficam só na ficha. JSON e GraphML levam os nós e arestas, sem CPF. | `provar_painel_http.php`: SVG com `g-no--beneficio`, aresta e legenda; JSON com um nó da SEFAZ e o incentivo anexado, sem o indeferido; GraphML com o nó e os campos; `Provar` de grafo sem benefícios continua com o mesmo md5. | publicado em 15/12/2026 |
| RF-CTR-1 | P0 | No painel, cada contrato é identificado pela chave qualificada pela raiz do fornecedor (`base#raiz`, em que a base é a chave do agrupamento órgão\|processo\|tipo\|número), e `chave_contrato` guarda a base. A ata com vários fornecedores gera um item por raiz, cada um com a sua ficha, revisão, resumo, minutas, pacote de IA, histórico e retorno de caminho. O histórico do fornecedor mantém só os instrumentos de CNPJ dele (instrumento sem fornecedor identificado fica). Link antigo, sem `#`: abre a ficha se só um item tem a base; com mais de um, mostra a página "Esta chave tem N fornecedores" com a lista; com zero, "não encontrado". `tools/migrar_chave_contrato.php` leva as chaves já gravadas (revisão e retorno de caminho) para a forma qualificada. A página pública `/contratos` não muda. | `provar_contratacoes.php`: ata de 3 fornecedores gera 3 itens com chaves distintas e contexto sem perda; falso positivo de um não vale para os outros; histórico filtrado por raiz; migrador (plano, única, ambígua, órfã, chave longa, idempotência). `provar_painel_http.php`: duas fichas, cada uma com o seu fornecedor; chave antiga com a página de escolha; revisão só na ficha certa. | implementado em 17/12/2026; migrador pendente em produção |
| RF-CTR-2 | P1 | Na página pública `/contratos`, a chave de contrato que tem mais de um fornecedor (raízes de CNPJ diferentes, ata de registro de preço) vira uma linha por fornecedor; o instrumento sem fornecedor identificado entra em todas. Vale também para `/prazos`: no painel, um contrato por fornecedor; no público, o último prazo de cada fornecedor do processo. Com um só fornecedor, nada muda. | Feito (17/12/2026) |
| RF-BEN-5 | P1 | A tela `/painel/beneficios` reúne as duas bases em abas, com busca por empresa, CNPJ, norma ou processo e paginação; cada empresa com raiz leva à ficha; a rota exige sessão do painel e aparece no menu Explorar. A busca por CNPJ aceita a forma com ou sem pontuação: pontos, barra e hífen são ignorados apenas na comparação da coluna de CNPJ, preservando letras e números. | Teste HTTP: as duas abas e a busca encontram a empresa fictícia; a mesma busca com o CNPJ fictício formatado encontra nas duas abas; sem sessão, 403; `provar_menu_painel.php` confere o item e o menu em cima/baixo; manual e fluxograma citam a rota. | publicado em 15/12/2026; busca por CNPJ formatado corrigida e publicada em 18/12/2026 |
| RF-BEN-6 | P1 | Documentação viva e manual: `docs/fluxos` cobre a base, a carga, a ligação e a ficha; o manual ganha capítulo com a parte leiga, o método, a ilustração e as fontes. | `tests/test_fluxos.py`, `tests/test_manual_painel.py`, `tools/auditoria_painel.py --verificar`, `tools/archify_painel.py --verificar` e os testes de auditoria verdes; manual 1.47 e HTML regenerado. | publicado em 15/12/2026 |
| RF-BEN-7 | P1 | A lista de CNPJs exportada para a carga local da Receita inclui as raízes com benefício presente na SEFAZ-RJ e as linhas ligadas da CPPDE, sem quebrar instalação anterior à migração 064. | Teste em MySQL descartável: `doerj_vinculos.cnpjs()` devolve contratada, SIGA, SEFAZ e CPPDE presentes, sem duplicar e sem as linhas `presente = 0`; o exportador continua funcionando quando as tabelas novas não existem. | publicado em 15/12/2026 |

Critério de aceitação geral: `Empresas::PESOS`, `PESOS_CONTRATO`, fatores, limiares, perguntas, regras de casamento e a ficha
pública `/empresas/...` ficam iguais. Benefício e incentivo são contexto para conferência, nunca pontuação nem acusação.
Nenhuma tabela ou arquivo guarda CPF; os nomes de sócios continuam restritos ao que a ficha já mostra.

**Fora desta entrega e ainda pendente:** gerar e gravar no servidor os arquivos da próxima carga local da Receita
(cadastro, sócios e linha do tempo) com as raízes de benefício já incluídas na lista exportada; agendar as duas cargas
no cron. A migração 064, a tela, o manual e a auditoria já estão em produção; os coletores foram usados na carga
local e não foram para o pacote do `Publicar` nem para o cron. A fonte da SEFAZ pode responder um desafio de
navegador; a carga aceita JSON baixado pela tela ou `--navegador` (Playwright opcional).

## Ficha de contrato com storytelling — 13/12/2026

Reorganização editorial da ficha restrita em `/painel/contrato?chave=...`, a partir do [wireframe de 13/12/2026](docs/ux-discovery/2026-12-13-wireframe-ficha-contrato-painel.md). **Nada aqui muda score, peso, fator, limiar, fonte, regra de casamento, permissão, o resumo de uma página ou a página pública de contratos.**

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-NAR-15 | P1 | A ficha do contrato segue seis etapas na ordem do HTML: identidade, motivo da triagem, fontes, custo, histórico e o que conferir. A pergunta e as datas continuam acima da pontuação; os fatores vêm antes da ficha técnica e do custo; as minutas fecham a página depois do histórico. | Teste HTTP encontra `ficha-etapa-01` a `06` nessa ordem, `k-fat` antes de `k-dados` antes de `k-his`, as minutas depois do histórico e nenhuma grade de três colunas; a página lê inteira sem JavaScript e a impressão mantém a sequência. | publicado em produção em 13/12/2026 |
| RF-NAR-16 | P1 | A ficha completa passa a mostrar "O que esta ficha não mostra" e a orientação de triagem, com o mesmo texto de limites usado no resumo; a etapa de custo diz que, sem comparação de preço, a pergunta segue em aberto. | Teste HTTP encontra `k-nao`, o texto de limites e o aviso final; a ficha não afirma regularidade pela ausência de preço. | publicado em produção em 13/12/2026 |

Critério de aceitação geral: `Empresas::PESOS_CONTRATO`, `Empresas::perguntasDe`, limiares, fontes e regras de casamento ficam iguais; `_contrato_resumo.php` e a página pública de contratos não são alterados; o manual do painel acompanha a tela no mesmo commit.

## Tabela em cartões no celular — 13/12/2026

As tabelas do portal, da área interna e do painel passam a virar cartões em tela estreita, sem perder o conteúdo nem a leitura sem JavaScript.

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-UI-06 | P1 | Em telas de até 760 px, toda tabela com `<thead>` e linhas simples vira uma sequência de cartões; cada célula mostra o rótulo da coluna acima do valor. Tabelas de chave/valor, as de Créditos (que já têm cartão próprio) e as com `rowspan`/`colspan` no corpo continuam como estão. | Teste de CSS/JS e verificação em navegador: no celular a tabela fica `display:block`, as células viram blocos com `data-label`; no desktop continua `table`; sem JavaScript a tabela original permanece; os dois layouts carregam o CSS e o JS. | publicado em produção em 13/12/2026 |

Critério de aceitação geral: nenhum conteúdo é escondido; a tabela e o `<thead>` continuam no HTML (o cabeçalho só é recortado visualmente); os rótulos vêm do texto do cabeçalho; a regra não altera dados, filtros, score ou navegação.

## Grafo exportável em texto — 13/12/2026

O grafo da ficha da empresa passa a ter uma versão de texto para outros programas, sem duplicar a regra do desenho e sem incluir CPF.

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-NAR-14 | P1 | A ficha da empresa oferece `?grafo=json` e `?grafo=graphml`, com todos os nós e arestas que o painel conhece (sócios, vinculadas, órgãos, sanções, candidatos e tomadas), não só o recorte visual. | Teste HTTP com sessão encontra o formato `lupalegal.grafo/1`, nós e arestas, o aviso de indício e nenhum CPF; GraphML tem `<node>` e `<edge>`; sem sessão, 403. | publicado em produção em 13/12/2026 |

Critério de aceitação geral: o desenho do grafo continua o mesmo; a exportação não altera score, pesos, fatores, filtros ou casamento; a rota exige sessão do painel; o JSON/GraphML não leva CPF nem CPF mascarado; as listas completas vão além do corte de 6/8/4 do desenho.

## Ficha de empresa com storytelling — 13/12/2026

Reorganização editorial da ficha restrita em `/painel/empresa/...`, a partir do [wireframe de 13/12/2026](docs/ux-discovery/2026-12-13-wireframe-ficha-empresa-painel.md). **Nada aqui muda score, peso, fator, limiar, fonte, regra de casamento, permissão ou a ficha pública `/empresas/...`.**

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-NAR-12 | P1 | A ficha restrita da empresa segue sete etapas na ordem do HTML: identidade, motivo da triagem, fontes, relações, composição societária, contratações e o que conferir. | Teste HTTP encontra `ficha-etapa-01` a `07` nessa ordem, os títulos das sete etapas e `c-gra` antes de `c-soc` antes de `c-con`; a página lê inteira sem JavaScript e a impressão mantém a sequência. | publicado no repositório público em 13/12/2026 |
| RF-NAR-13 | P1 | A frase ambígua "sem sinal nesta pergunta" deixa de aparecer na ficha e no resumo copiável; em seu lugar, a ficha explica que nenhum fator do grupo apareceu nas bases consultadas e que a ausência não encerra a verificação. | Teste HTTP não encontra a frase antiga e encontra o texto novo na ficha da empresa e na do contrato; o resumo copiável usa a mesma formulação. | publicado no repositório público em 13/12/2026 |

Critério de aceitação geral: `Empresas::PESOS`, `PESOS_CONTRATO`, `Empresas::perguntasDe`, limiares, fontes e regras de casamento ficam iguais; a ficha pública `/empresas/...` não é alterada; o manual do painel, os fluxogramas e a cobertura das telas acompanham a tela no mesmo commit.

## Relatório executivo do painel — 13/12/2026

**Implementado localmente, não publicado.** Anexo derivado do painel para reunião e prestação de contas, no formato do [hire-your-mck](https://github.com/brianlee0113/hire-your-mck) (MIT). Não é tela do painel, não roda no servidor e não substitui a ficha nem os autos.

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-REL-1 | P2 | `tools/deck_triagem.py` lê só agregados do cache do score e grava um spec 0.1, um PPTX de 7 slides e uma planilha de fontes por slide, com o renderizador externo fixado em 1.4.0. | `--autoteste` e `tests/test_deck_triagem.py` verdes; `uvx hire-your-mck check` sem falhas nem avisos no piloto; nenhum nome, CNPJ, CPF ou detalhe de fator no PPTX e no XLSX. | publicado no repositório público em 13/12/2026 |

Critério de aceitação geral: o anexo usa só agregados e pseudônimos; o `check` do formato passa; o PPTX e o XLSX não contêm dado pessoal nem razão social; a saída fica em `relatorios/`, fora do git; o painel, o score e a ficha pública não mudam.

## Navegação investigativa — 12/12/2026

RF-NAR-11. O mapa da entrada abre um exemplo fictício sem consulta ao banco. Na Visão geral, o município dá acesso às empresas da camada Sedes, também por seleção textual e sem JavaScript.

RF-NAR-9 e RF-NAR-10 (P0, implementados localmente). A Visão geral oferece três tarefas, incluindo “Recebi uma denúncia”, e quatro perguntas com destinos existentes. As filas de empresas e contratos explicam o recorte e permitem voltar da ficha ao item com filtros e página, inclusive sem JavaScript.


O menu compartilhado apresenta **Fluxos** no grupo **Cruzamentos**, com o mesmo destino no desktop e no celular.

RF-NAR-17 (P2, publicado em produção em 15/12/2026). O menu do painel não cria rolagem horizontal: a partir de 1480 px os destinos usam espaçamento compacto e, quando o conjunto não cabe, os itens quebram em linhas dentro de cada grupo, sem esconder destinos; os grupos encolhem e os itens permanecem inteiros. Abaixo de 1480 px, o botão "Menu" mantém os mesmos destinos e grupos. Aceite: em 360, 390, 768, 1024, 1280, 1366, 1440, 1480, 1536, 1600, 1680, 1746 e 1920 px, a largura da página é igual à da janela, sem rolagem horizontal; `tests/provar_menu_painel.php` continua verde.

## Narrativa investigativa no painel (piloto) — 12/12/2026

Está no ar no lupalegal.rio desde 12/12/2026; este repositório é a cópia pública do piloto, portada do repositório de origem em 12/12/2026.

Origem: [estudo de UX de 12/12/2026](docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md). Cada achado do estudo foi conferido no código antes de virar requisito; o que não foi conferido fica em "Dúvidas". **Nada aqui muda score, peso, fator, limiar ou regra de casamento.**

| Id | Prio | Requisito | Aceite | Status |
|---|---|---|---|---|
| RF-NAR-1 | P0 | Ficha do contrato com sanção na assinatura abre por uma pergunta ("A restrição alcançava a empresa na assinatura?") e pelas datas, **acima da pontuação**: início e fim do intervalo da sanção, assinatura (ou "sem data de assinatura lida"), primeira publicação no Diário (ou contratação no SIGA), qual data o painel usou e a leitura pela outra data. | As datas e a pergunta estão no HTML cru, em ordem cronológica, antes de "de 100 pontos"; sem JS e sem CSS a página lê inteira. | implementado e publicado em 12/12/2026 |
| RF-NAR-2 | P0 | Na mesma ficha: "O que pode mudar a leitura" (explicação legítima do roteiro e alternativas genéricas), "O que pedir primeiro" (roteiro: o que resolve e onde), duas ações igualmente visíveis, "Conferir documentos" e "Registrar por que o sinal pode não se aplicar" (formulário de dúvida existente, que não absolve), "Como verificar" aberto no fator da pergunta e os demais fatores listados como questões separadas. | Teste HTTP encontra as seções e os dois links; o formulário de dúvida continua o mesmo. | implementado e publicado em 12/12/2026 |
| RF-NAR-3 | P0 | Resumo do contrato (`/painel/contrato?chave=...&resumo=1`), uma página para imprimir e copiar: pergunta, datas, alternativas, pedido documental, outros sinais à parte, fontes com data, data da consulta e limites. Texto gerado pelo painel separado da **decisão do analista** (pendente de documento, sinal afastado com justificativa, aprofundar análise), enviada por POST e só devolvida na página: **nada é gravado**. Sem nome de pessoa física no texto copiável. | O texto copiável contém o motivo, a ressalva e a referência; a decisão aparece rotulada como observação humana; nenhuma tabela nova. | implementado e publicado em 12/12/2026 |
| RF-NAR-4 | P0 | Resumo da empresa leva **quais** fatores motivaram a triagem, com o detalhe pseudonimizado, e não só a contagem. Sanção sem datas diz "datas não informadas na fonte" (ou "a partir de X, sem data final"), nunca "— a —". | Teste com sanção sem datas; texto copiável com os fatores e sem nome de sócio. | implementado e publicado em 12/12/2026 |
| RF-NAR-5 | P1 | Prazos críticos: dizer de que se compõe o total da janela (vencidos, a vencer em até 90, sem vigência lida, datas invertidas) e separar a agenda de prazos conhecidos da fila de saneamento. Os períodos de 30/60/90 são cumulativos e a tela diz isso. | A soma mostrada fecha com o total em teste. | implementado e publicado em 12/12/2026 |
| RF-NAR-6 | P1 | Fluxos: quando o total da unidade muda 50% ou mais entre os períodos, a tela mostra o denominador e pede conferir cobertura antes de interpretar a variação. | Teste com queda de ~99%. | implementado e publicado em 12/12/2026 |
| RF-NAR-7 | P1 | Visão geral: "Contratos com indício" vira "Contratos com risco alto ou médio"; "falsos positivos registrados (ativos)" diz que é contagem de marcações em vigor, não taxa de erro. | Teste HTTP nos rótulos. | implementado e publicado em 12/12/2026 |
| RF-NAR-8 | P0 | Pergunta C separada de preço: texto por escopo (empresa: fatia grande ou crescente da unidade; contrato: cresceu além do previsto), pergunta de preço como nota à parte, sem letra e fora da contagem, com resposta fixa "em aberto"; chaves A/B/C, mapas por fator e regra de nível intactos. Decisão do usuário de 12/12/2026 (revê a decisão 5 de 08/12/2026). | Teste: nenhum "Está caro" no painel; `perguntasDe` e níveis iguais; nota de preço na ficha e no resumo. | implementado e publicado em 12/12/2026 |

**Fora deste piloto (P1 a P3 do estudo), por decisão a tomar ou dado a conferir:** comparar a entrada de três tarefas já implementada com a alternativa de seis missões, vínculo ligado ao item disputado (P2), histórico de decisões por equipe (P3; exige decidir minimização, retenção e permissões), reconciliação dos universos de sanções (384, 82, 15 e 96 na sessão do estudo; exige conferir na base de produção) e o ensaio de usabilidade com seis pessoas.

## Lente do controle externo (TCE-RJ como objeto de análise) — proposta em 11/12/2026

Status: **pendente, bloqueado por decisão do usuário e por verificação de fontes**. Prioridade a definir. Nenhum código até a
decisão.

**Contexto (trazido pelo usuário; conferido em parte nas fontes primárias, ver "Conferência" abaixo):** as Operações Quinto do Ouro e Descontrole (2016–2017,
desdobramentos da Lava Jato no Rio) apontaram um esquema em que conselheiros do TCE-RJ cobravam percentuais de empresas em troca de
favorecimento na fiscalização de contratos (1999–2016). As ações penais tramitam no STJ (denúncia recebida em 2019; julgamento e
condenação por lavagem em 2026, segundo o levantamento). Daí a pergunta: o painel trata o TCE-RJ como fonte de gabarito e de medida
(seção "Decisões do TCE-RJ" da ficha); quem fiscaliza também precisa ser olhado.

**O que a lente faria (alternativas, nenhuma escolhida):**

| Alternativa | O que mostra | Risco principal |
|---|---|---|
| A. Decisões favoráveis em contratos depois judicializados | Empresas com contas ou contratos aprovados pelo TCE-RJ no período apurado (1999–2016) que aparecem nas ações penais ou em colaborações homologadas | Depende de lista de empresas tirada de decisão judicial; sem ela, vira suspeita por associação |
| B. Decisões revistas | Votos do TCE-RJ depois anulados ou reformados (recurso, revisão, Judiciário), por empresa | Revisão é rotina processual; precisa de base de comparação para não acusar o normal |
| C. Obras citadas nas operações | Contratos estaduais das obras nomeadas nas ações (ex.: Maracanã, Linha 4, PAC Favelas) e o que o TCE-RJ decidiu sobre eles | Cobertura do acervo para esses contratos antigos não medida |
| D. Só aviso, sem lente | A ficha diz que ausência de medida do TCE-RJ não atesta regularidade (já entra com a seção "Decisões do TCE-RJ") | Nenhum; não responde à pergunta |

**Regras, se for feita:**

- Só entra fato com decisão judicial identificada (número do processo, tribunal, data); notícia é pista, não fonte. Nada de
  inferência do tipo "o relator X decidiu, logo a decisão é suspeita".
- A lente é sobre decisões, processos e empresas, não sobre pessoas: nenhum nome de conselheiro no painel, no score ou nos
  registros de falso positivo (regra 5 de `docs/falsos-positivos.md`). A sigla do relator, que a API devolve, fica guardada só como
  dado bruto do voto (`tcerj_voto.relator`), sem ligação a nome.
- Fora do score até passar pela conferência do topo da fila e pela regra de falsos positivos.

**A verificar antes de decidir:**

1. ~~Nas fontes primárias (STJ, MPF), a situação de cada ação penal.~~ **Conferido em 11/12/2026**; o resultado está abaixo. Ficam
   em aberto o andamento atual da APn 897 e a situação funcional de cada réu.
2. Se a Pesquisa Textual cobre votos de 1999–2016 (a API foi testada só com votos de 2018 a 2026).
3. Se alguma decisão judicial lista as empresas e os contratos envolvidos (sem isso, as alternativas A e C ficam sem base).

**Conferência nas fontes primárias (11/12/2026).** Lidas as páginas oficiais do STJ e do MPF; sem nome de pessoa aqui, pela regra
acima.

| Fato | Situação | Fonte oficial |
|---|---|---|
| Afastamento cautelar de seis conselheiros por 180 dias, prorrogável (Op. Quinto do Ouro), a referendar pela Corte Especial | **Verificado** (07/04/2017; processo sob segredo, número não divulgado) | [STJ, 07/04/2017](https://www.stj.jus.br/sites/portalp/Paginas/Comunicacao/Noticias-antigas/2017/2017-04-07_17-06_Determinado-afastamento-de-seis-conselheiros-do-TCE-do-Rio.aspx) |
| APn 897 (corrupção, organização criminosa), cinco conselheiros réus, relatora na Corte Especial; julgamento mantido no STJ; um dos réus aposentado desde 02/2022 | **Verificado** (sessão de 25/04/2023) | [STJ, 26/04/2023](https://www.stj.jus.br/sites/portalp/Paginas/Comunicacao/Noticias/2023/26042023-Julgamento-de-conselheiro-do-TCE-RJ-acusado-de-corrupcao-passiva-vai-continuar-no-STJ.aspx) |
| APn 927 (lavagem): um conselheiro condenado a 13 anos, regime fechado, perda do cargo; a esposa também condenada; por maioria; corrupção antecedente prescrita, lavagem julgada; fatos de 1999 a 2016 | **Verificado** (julgamento em 04/02/2026) | [STJ, 05/02/2026](https://www.stj.jus.br/sites/portalp/paginas/comunicacao/noticias/2026/05022026-corte-especial-condena-conselheiro-do-tce-rj-a-13-anos-de-prisao-por-lavagem-de-dinheiro.aspx); [MPF, 04/02/2026](https://www.mpf.mp.br/o-mpf/unidades/procuradoria-geral-da-republica-pgr/noticias/apos-acao-do-mpf-stj-condena-conselheiro-do-tce-rj-e-esposa-por-lavagem-de-dinheiro) |
| Pena da esposa na APn 927 | **Resolvida no acórdão (12/12/2026)**: 3 anos e 8 meses, em regime aberto, substituída por restritivas de direito (o MPF estava certo, a notícia do STJ arredondou); reduzida para 2 anos e 8 meses nos embargos de 07/10/2026. O perdimento de R$ 3.799.872,57 é para a União | acórdão da APn 927 e dos EDcl, na Jurisprudência do STJ |
| Relatora vota pela condenação dos cinco na APn 897 (penas de 27 a 55 anos) e pedido de vista suspende (16/09/2026) | **Não verificado em fonte oficial**: só imprensa regional (ex.: [Tribuna do Sertão](https://www.tribunadosertao.com.br/rj-em-foco/2026/09/17/980434-apos-relatora-no-stj-votar-para-condenar-conselheiros-do-tce-rj-ministro-pede-vista-e-julgamento-e-suspenso)); nenhuma notícia do STJ ou do MPF achada | — |
| "Ex-conselheiros", aposentadorias (uma em 05/2025) e perda de cargo por outra condenação | **Não verificado em fonte oficial** (imprensa) | — |
| Empresas e contratos do esquema | **As fontes oficiais não nomeiam empresas**: falam em percentuais sobre "contratos celebrados pelo estado" | as duas de 2026 |

**Divergência resolvida nos atos do TCE-RJ (11/12/2026):** o réu da APn 897 que assina o Acórdão 083874/2024-PLEN como
"Presidente em exercício" tinha voltado ao cargo. Sequência, toda em documento do próprio Tribunal salvo onde dito:

| Data | Fato | Fonte |
|---|---|---|
| 07/04/2017 | Afastado com outros cinco conselheiros | STJ (acima) |
| 08/08/2023 | "A Justiça" autoriza o retorno às funções; em 15/08/2023 ainda não tinha reassumido nem pedido aposentadoria. A nota não diz qual tribunal nem o número da decisão | [Nota da Presidência do TCE-RJ, 15/08/2023](https://www.tcerj.tc.br/portalnovo/noticia/presidencia_do_tribunal_de_contas_do_estado_do_rio_de_janeiro) |
| 11/12/2024 | Preside a sessão plenária como presidente em exercício (assina em 20/12/2024) | Acórdão 083874/2024-PLEN (PDF da Pesquisa Textual) |
| 17/02/2025 | Presente no Plenário Virtual | [Acórdão 005120/2025-PLENV](https://www.tcerj.tc.br/documento-webapi-externo/api/documento/acordao/5120/2025) |
| sem data | Não consta da página "Composição Atual" | [Composição Atual](https://www.tcerj.tc.br/portalnovo/pagina/composicao-atual) |
| 19/05/2025 | Aposentadoria | **Só imprensa**, não verificado em ato oficial |

Duas observações para quem usar isto: (1) a decisão que autorizou o retorno não foi localizada; (2) a mesma página "Composição
Atual", sem data, ainda lista como conselheiros o réu condenado na APn 927 com perda do cargo (04/02/2026) e o réu que a imprensa
diz seguir afastado. Página sem data não serve para afirmar situação funcional; a perda do cargo pode depender do trânsito em
julgado, que não foi verificado.

**Implicação para o projeto:** um réu de ação penal por corrupção no próprio Tribunal compôs o quórum e presidiu sessões entre 2023 e 2025
(se relatou processos não foi verificado). Decisões desse período existem na base que a ficha passou a mostrar. Isso reforça o aviso da seção "Decisões do TCE-RJ" e é exatamente
o tipo de cruzamento que a lente faria; continua valendo a regra de não ligar sigla de relator a nome de pessoa no painel.

**Um conselheiro titular afastado por decisão judicial em agosto de 2026 (conferido em 12/12/2026 nos atos do TCE-RJ).** A ficha
mostrou um voto com rótulo "correção de voto do conselheiro JGG na sessão de 16/09/2026 (vencido)" (processo 110.097-2/24,
representação da SGE contra o INEA). A sequência, toda em documento do próprio Tribunal:

| Data | Fato | Fonte |
|---|---|---|
| 06/07 a 04/08/2026 | Férias; substituído no Plenário Virtual | Atas de 20/07 e 27/07/2026 |
| 03/08/2026 | Assina digitalmente o voto-revisor do 110.097-2/24 (manutenção da cautelar), depois marcado "VENCIDO" | PDF do voto, Pesquisa Textual |
| 05/08/2026 | Participa do Plenário; o relator (conselheiro-substituto) mantém seus votos nos quatro processos do INEA com voto-revisor | Ata de 05/08/2026 |
| 12/08/2026 | Consta do quórum ("Conselheiros presentes") | Acórdão 28548/2026-PLEN, ata nº 28 |
| 17/08/2026 | Ausente "em decorrência de decisão judicial" | Ata de 17/08/2026 |
| 24/08 a 16/11/2026 | Um conselheiro-substituto atua "em substituição" a ele em todas as 14 sessões ordinárias achadas | Atas de 24/08 a 16/11/2026 |
| 16/09/2026 | O relator vota pela retificação e retorno nos quatro processos; o voto-revisor de 03/08 fica registrado como vencido | Ata de 16/09/2026 |

Portanto ele **não votou** em 16/09/2026: o documento dessa data é o voto escrito antes do afastamento, registrado como vencido
quando o processo voltou à pauta. Desde 17/08/2026 ele não aparece votando.

**Quem é e por que voltou (12/12/2026).** As notícias oficiais do STJ (03/10/2025, 21/10/2025 e 05/02/2026) e do MPF (04/02/2026)
dão o nome do réu da APn 927. É o mesmo nome do gabinete que assina o voto acima: o conselheiro condenado em 04/02/2026 a 13 anos,
com perda do cargo, é este. Nenhuma dessas quatro notícias fala de afastamento, retorno, habeas corpus ou trânsito em julgado.
Na ata de 15/10/2025 ele já estava de volta ao Plenário e diz, na própria fala, que esteve "afastado há muito tempo". Então
participou de sessões depois de ser condenado e antes de ser afastado de novo (fevereiro a agosto de 2026).

| Afirmação | Situação | Fonte |
|---|---|---|
| Voltou em 09/2025 | **Verificado (STF)**: HC 235049, relator ministro Nunes Marques. Em 02/09/2025, numa reconsideração em agravo, a cautelar de afastamento é revogada por excesso de prazo (mais de dois anos na pendência da ação penal); publicada em 04/09/2025 | Portal do STF, andamentos do HC 235049; Jurisprudência do STF |
| Em 08/2026 o STF "revogou" a volta | **Verificado, com correção**: em 03/08/2026 o relator julgou prejudicados o habeas corpus, o agravo e o pedido de extensão de outro conselheiro, por perda de objeto: o STJ tinha decretado a perda do cargo em 04/02/2026. Não é uma revogação com novo fundamento cautelar. Publicada em 06/08/2026, com ofício expedido no mesmo dia. A Segunda Turma negou o agravo da defesa (acórdão de 08/09/2026, sessão virtual de 28/08 a 04/09) e rejeitou os embargos; o HC transitou em julgado em 10/12/2026. No agravo, a defesa alegava que a perda do cargo ainda não tinha transitado em julgado; a Turma respondeu que a declaração da perda do cargo "constitui novo título" que substitui a cautelar, sem dizer que a condenação é definitiva | idem; inteiro teor do acórdão de 08/09/2026 |
| Afastamento no TCE-RJ em agosto de 2026 | **Verificado (DOERJ, Parte IB, 21/08/2026)**: o Ato Executivo 27.807, de 20/08/2026, do presidente do TCE-RJ, declara o afastamento do cargo "com efeitos a contar de 19 de agosto de 2026, em cumprimento à decisão do Superior Tribunal de Justiça", com base em parecer da Procuradoria-Geral no processo TCE-RJ 302.123-9/26. O Ato Executivo 27.808, da mesma data, convoca o substituto, cita o afastamento "decretado pelo Superior Tribunal de Justiça" e diz que o Tribunal passa a funcionar com quatro titulares e três substitutos. A decisão do STJ em si continua não lida: não está na Jurisprudência do STJ, e o processo 302.123-9/26 não está na Pesquisa Textual do TCE-RJ. **Provável origem (12/12/2026):** a Pet 15988/DF (STJ, 2023/0191835-6, relatora da APn 927), em que o conselheiro pede o fim do afastamento cautelar. O acórdão do AgRg na Pet 15988 (Corte Especial, 04/10/2023, DJe 20/10/2023) diz que o afastamento "foi deferido no recebimento da denúncia da APn 927/DF". O DJEN de 14/08/2026 (publicação em 17/08) traz "vista para ciência da decisão de fls. 140/141" nessa Pet: é a única decisão do STJ no nome do conselheiro entre o HC do STF julgado prejudicado (03/08) e a ausência "em decorrência de decisão judicial" na ata do TCE-RJ de 17/08. O conteúdo não foi lido: a Pet não aparece na consulta processual pública, e a decisão não está na base de decisões monocráticas. Nos andamentos públicos da APn 897 e da APn 927 não há decisão de afastamento em agosto de 2026 | DOERJ, Parte IB, 21/08/2026 (ids 2758248 e 2758249) |
| Embargos de declaração contra a condenação | **Verificado (STJ)**: EDcl na APn 927, Corte Especial, 07/10/2026, DJEN 11/11/2026. Por maioria, acolhidos em parte só para aplicar a atenuante de idade (mais de 70 anos): pena reduzida para 10 anos e 10 meses e 264 dias-multa. Mantido todo o resto, inclusive a perda do cargo. Cinco ministros votaram por absolver | Jurisprudência do STJ, acórdãos |
| Trânsito em julgado da APn 927 | **Não verificado**; a consulta processual do STJ não foi lida | — |
| A remuneração continua | **Só imprensa** | — |

A sequência nas fontes primárias: o STF julga o habeas corpus prejudicado por causa da perda do cargo decretada pelo STJ
(03/08/2026, ofício em 06/08); ele ainda vota em 12/08; em 17/08 a ata o dá como ausente "em decorrência de decisão judicial";
em 20/08 o presidente do TCE-RJ declara o afastamento a partir de 19/08, em cumprimento a decisão do STJ. Em agosto de 2026 a
condenação ainda não tinha transitado em julgado (era o argumento da defesa no STF); se transitou depois dos embargos de
07/10/2026 não foi verificado.
Verificado em 12/12/2026: portal do STF e Jurisprudência do STJ pelo navegador (os dois recusam consulta por script, 403), e o
caderno do Tribunal de Contas do DOERJ, baixado com `tools/doerj_download.py --todos`. Pontos de partida: pesquisas de dois
outros agentes (DeepSeek e Codex), cujas afirmações foram todas conferidas. O DeepSeek errou ao dar os embargos como "não
achados" e afirmou sem fonte que não houve nova decisão em agosto; o Codex achou os atos do TCE-RJ e o acórdão de 08/09/2026.

**Nota para o projeto:** os atos do próprio TCE-RJ saem no DOERJ, na Parte IB (Tribunal de Contas): é a fonte primária para
afastamentos, convocações e composição do Tribunal. Desde 12/12/2026 a coleta diária baixa a Parte I e a Parte IB, e a limpeza de
14 dias poupa a IB, que vira acervo (~300 KB por dia). Nada lê a IB ainda: o pipeline processa só a Parte I, pelo nome do arquivo.
O acervo começa na data da publicação; dias anteriores se baixam com `tools/doerj_download.py --inicio ... --fim ...`.

**Presença depois da condenação, em documentos do TCE-RJ:** quórum de 17/11/2025 (ata 42); sessões de 04/02/2026 (o próprio dia
da condenação) e de 11/03/2026; quórum de 25/05/2026; sessão de 01/07/2026; quórum de 12/08/2026. É uma amostra da busca, não a
lista completa.

**Consequência para a lente:** sem decisão judicial que nomeie empresas e contratos, as alternativas A e C continuam sem base. O que
existe de verificável é a moldura (período 1999–2016, percentuais sobre contratos estaduais), que serve à alternativa D e ao aviso
da ficha.

**Critério de aceitação (quando houver decisão):** cada item da lente mostra a decisão judicial de origem com número e data; nenhum
item depende de nome de pessoa; nenhuma empresa aparece por associação sem decisão que a cite.

## Decisões do TCE-RJ na ficha da empresa — 11/12/2026

| # | Requisito | Critério de aceite |
|---|---|---|
| RF-TCE-1 | A ficha da empresa, o resumo de triagem e o bloco "Para a triagem" mostram os votos e acórdãos do TCE-RJ que citam o CNPJ da empresa, com a medida classificada (pagamento, débito, multa, menção, autora), órgão, natureza, data, sessão, relator (sigla) e link do PDF. **Fora do score**: nenhum fator, nenhum peso. | `tests/provar_painel_http.php`: seção `c-tce` com contagem, rótulos, link com "indentificador", rodapé "Fora do score", ordem (pagamento antes de autora), linha do bloco, empresa sem consulta = "Ainda não consultado", score inalterado. |
| RF-TCE-2 | O casamento é só pelo CNPJ (raiz) escrito no próprio trecho do voto; empresa autora do pedido nunca aparece como alvo; CPF nunca é gravado; só VOTO e ACÓRDÃO. | `tests/test_doerj_tcerj.py` (classificação, mascaramento, descarte sem a raiz, filial aceita, categoria eTCERJ ignorada). |
| RF-TCE-3 | A coleta diária (600 raízes, 2 s entre pedidos) trata 200 sem o formato como erro e 400 "sem resultados" como vazio; erro mantém os votos anteriores e 5 erros seguidos param o lote sem derrubar o cron. | `test_doerj_tcerj.py::test_interpretar_resposta`; `tests/test_doerj_cron.py` (etapa no cron). |

### Revisão a partir do parecer externo de 12/12/2026 (`docs/consultoria/2026-12-12-decisoes-tcerj.md` no repositório privado)

Status por item; o plano e as dependências estão em [STEPS.md](STEPS.md), seção "Próximas fases — TCE-RJ". **Todo o módulo fica fora do score**, inclusive o que vier dos PDFs e da validação.

| # | Requisito | Critério de aceite | Status |
|---|---|---|---|
| RF-TCE-P0 | Consulta incompleta (total anunciado maior que o visto, página vazia no meio, limite de páginas) vira `parcial` e acrescenta sem apagar; resposta com total e sem resultados é erro. Classificador: `multa` só palavra inteira; retenção tributária não é suspensão; citação é medida própria (`citacao`, apuração, não imputação), inclusive o devedor citado em lista ("o montante de ...; A citação determinada"); autoria e responsável não atravessam o CNPJ de outra parte; "o montante" só com termo de débito no trecho. CPF com grupos separados por espaço é mascarado. Rótulos e texto copiado dizem "possível" e listam os processos. Fila: erro volta logo depois das nunca consultadas. | `test_doerj_tcerj.py` (casos de regressão do parecer); `provar_painel_http.php` (rótulos, aviso de consulta parcial, texto copiado); 161 documentos reais da bateria reclassificados e comparados. | implementado (lupalegal b850241, 2fb9146; portal ee283ca); produção pendente |
| RF-TCE-4 | **Painel mínimo de cobertura** (fecha o P0), em `/painel/tcerj`, leitura pura. Feito: raízes elegíveis (universo de contratos comparado com `tcerj_consulta`, não só a tabela de consultas), nunca consultadas, ok, parcial, erro, fora do formato numérico; idade mediana e máxima da última consulta sem erro; último lote; documentos, GUIDs, processos e raízes; documentos por medida. **Falta (P0, exige migração em `tcerj_consulta`):** data da última consulta válida separada da última tentativa (hoje o erro sobrescreve `consultado_em`); quantidade de documentos da consulta anterior, para contar as **raízes que passaram de documentos > 0 para 0** na última atualização; documentos descartados por formato (sem GUID, número ou ano), separados dos descartados por não citar o CNPJ no recorte; percentil 95 da idade. | prova HTTP com contagens de banco conhecido, incluindo uma raiz que perdeu todos os documentos e uma consulta com erro depois de uma válida. | parcial (lupalegal 5bcd523; portal ee283ca) |
| RF-TCE-5 | **Medida, resultado e papel separados.** `medida` diz o objeto (pagamento, débito, citação, multa, contratação, outra); `resultado` diz o ato do documento sobre ela: `pedido` (representação, requerimento), `proposta` (voto ou parecer que propõe), `aplicacao` (determina, aplica, condena), `manutencao` (mantém, nega provimento, indefere pedido de afastamento), `reducao` (reduz, revoga parcialmente), `afastamento` (afasta, revoga, exclui, torna sem efeito) ou `indeterminado` (o recorte não basta); `papel` diz a posição da empresa (`destinataria`, `autora`, `recorrente`, `consorciada`, `mencionada`). O afastamento nunca apaga a medida: "multa, afastamento" continua dizendo qual medida foi afastada. Na dúvida, `indeterminado`. Na tela, "possível" e "conferência pendente" até haver conferência humana. Implementado sobre o documento inteiro (AD-TCE-7, decidido pelo RF-TCE-8); o recorte só ordena a coleta. | `test_doerj_tcerj.py`, no mínimo: "afastar a multa aplicada à empresa" (multa, afastamento); "indeferir o pedido de afastamento da multa" (multa, manutenção); "não há razões para revogar a suspensão" (pagamento, manutenção); "a empresa requereu a revogação da medida" (pedido); "revogar parcialmente a suspensão" (pagamento, redução); "afastar a multa de Alfa e manter a de Beta" (afastamento para Alfa, manutenção para Beta); "julgar improcedente a representação formulada pela empresa" (autora; pedido negado, nunca favorável); "julgar improcedente a representação contra a empresa" (afastamento); recorte sem verbo decisório (indeterminado). | pendente (fase 1b) |
| RF-TCE-6 | **Agrupamento por processo.** Na ficha, os documentos do mesmo processo aparecem juntos, em ordem cronológica, cada um com sua medida, seu resultado e seu papel. Documentos do mesmo processo podem tratar de medidas, contratos e empresas diferentes: um afastamento não se estende sozinho às medidas anteriores, e o painel não marca a medida antiga como afastada; só mostra os documentos lado a lado para a conferência humana. Processos ordenados pelo documento mais recente. O texto copiado conta medidas adversas e afastamentos separadamente. | `provar_painel_http.php`: processo com aplicação e afastamento mostra os dois, na ordem das datas, e a aplicação continua com o rótulo próprio. | pendente (fase 1b) |
| RF-TCE-7 | **Linha do tempo integrada**, o centro da investigação da empresa no painel: soma aos eventos atuais (Receita, contratos, licitações, sanções) os documentos do TCE-RJ e as publicações posteriores dos contratos (aditivos, com valor quando houver). Cada evento diz que data é: assinatura, publicação, sessão, data do documento, início ou fim de vigência, ou produção de efeitos; a ordenação usa a data própria do evento, e nunca mistura tipos para sugerir uma sequência. Três níveis de vínculo, visíveis: `mesma_empresa` (só o CNPJ em comum, o padrão), `mesmo_processo` (identificador processual comum, na mesma fonte ou por referência cruzada) e `contrato_confirmado` (vínculo documental verificado com o instrumento). Filtros por links GET, sem depender de JavaScript: fonte, período, órgão, tipo de evento e conferência pendente; por contrato e por processo quando houver vínculo. Site público continua sem o TCE-RJ. | teste de `Empresas::linhaDoTempo` (tipos de data, nível de vínculo, filtros); `provar_painel_http.php` (evento TCE na ficha do painel, ausente na página pública; filtro por fonte). | pendente (fase 1a) |
| RF-TCE-8 | **Experimento dos 20 PDFs**, o primeiro item da fase 1, porque pode mudar onde vale investir no classificador. Amostra estratificada, 4 por grupo: suspensão de pagamento; débito ou ressarcimento; possíveis decisões favoráveis ou recursos; consórcios e várias empresas; classificados como simples menção (para achar medidas que o recorte perde). Grupo sem documentos suficientes é redistribuído e a falta registrada. Por documento: acessível; texto extraível sem OCR; número SEI; número e ano do contrato; órgão; empresa destinatária identificável; dispositivo localizado; resultado identificável; determinações e prazos; valores; referências a decisões e processos anteriores; informação relevante ausente do recorte; **a classificação atual mudaria com a leitura integral**. O percentual de documentos com medida da bateria (27 de 161) não serve para estimar volume de downloads: a bateria foi escolhida por ter decisões conhecidas. | `docs/tcerj-pdfs-experimento.md` com a matriz dos 20, a taxa de mudança de classificação e a decisão sobre a fase 2 e sobre onde implementar o RF-TCE-5. | **feito 12/12/2026**: a leitura integral muda 10 de 20 (4 falsos positivos, todos prorrogação de prazo transcrevendo citação anterior; 6 medidas escondidas em "menção", 3 delas entre as 4 menções sorteadas); PDF 20/20 acessível e sem OCR; 6 de 20 com CPF completo. Decisão em AD-TCE-7. |
| RF-TCE-9 | **Validação contínua**, 30 documentos por lote: 15 sorteados ao acaso do lote inteiro e 15 dirigidos (5 com possível medida, 3 com possível afastamento, 3 com várias partes, 4 menções difíceis). Aleatórios e dirigidos são relatados separadamente; estimativa conjunta só com ponderação. Conferência às cegas (sem o rótulo automático). Avaliadores: primeira leitura por uma IA independente, que não desenvolveu nem acompanhou as regras; segunda leitura de uma parte por outro avaliador; conferência humana periódica dos casos sensíveis e das divergências. Documentos usados para ajustar regras saem do conjunto de avaliação (desenvolvimento e avaliação separados). Cada lote registra a versão do classificador, a semente e as divergências. Leitura dos números: 30 sem erro numa classe ainda admite erro de até ~9,5% (limite superior unilateral de 95%); serve para achar problemas cedo, não para certificar uma classe; a confiança vem da acumulação (50 lotes = 1.500 documentos). | `tools/tcerj_amostra.py` testado (sorteio reprodutível pela semente, cotas por grupo, planilha de conferência sem rótulo, exclusão dos documentos de desenvolvimento); lotes em `docs/validacao-tcerj/`. | pendente (fase 1a) |
| RF-TCE-10 | **Visão por órgão**: "Documentos do TCE-RJ associados a este órgão, encontrados durante a pesquisa das empresas monitoradas." Contagens distintas de processos (número), documentos (GUID), empresas mencionadas (raiz), referências a medidas (evento classificado) e contratos confirmados (instrumento identificado), sem multiplicar um documento pelas raízes que o encontraram. O órgão do TCE é o jurisdicionado do processo: não prova que cada empresa mencionada tenha contrato com ele. | prova com um documento que cita cinco raízes do mesmo órgão: 1 documento, 5 empresas, nenhuma duplicação. | pendente (fase 2) |
| RF-TCE-11 | **Coleta uma vez por documento**: um documento citado por várias raízes é baixado, lido e classificado uma vez e aproveitado por todas; extração temporária do PDF, guardando só os campos necessários e tratados (CPF mascarado). Modelo proposto em AD-TCE-5; nenhuma migração estrutural antes do RF-TCE-8. | decisão registrada em ARCHITECTURE.md antes de baixar PDFs em produção. | pendente (estudo, fase 2) |
| RF-TCE-12 | **Prorrogação de prazo não é medida nova.** Documento de natureza "Solicitação de prorrogação de prazo" transcreve a decisão anterior; a medida que o recorte acha nele vira `mencao`. Na bateria, 12 dos 27 documentos com medida têm essa natureza. | teste com recorte de prorrogação contendo "citação" e "débito" → `mencao`; reclassificação das 15 raízes em produção. | implementado 12/12/2026 (classificador `2026-12-12.2`); na bateria muda exatamente os 12 de prorrogação |
| RF-TCE-13 | **Leitura do dispositivo por modelo** (AD-TCE-7, AD-TCE-8, AD-TCE-9). Para cada par documento × empresa de `tcerj_voto`, o coletor baixa o PDF uma vez por GUID (assinatura `%PDF` conferida), extrai o texto, mascara o CPF, localiza o dispositivo pela última âncora e pede ao Claude Opus 5.5 papel, medidas (medida, resultado, destinatário, trecho) e confiança, em JSON de esquema fechado. Fila: medida do recorte diferente de menção primeiro, depois as mais recentes. Teto de chamadas por execução. Grava modelo, versão do prompt, tokens e resposta bruta. O PDF e o texto completo são descartados; fica só o dispositivo mascarado. Sem tela nesta fase e fora do score. | `tests/test_doerj_tcerj_dispositivo.py` sem rede e sem chave (âncora, validação da resposta, contexto da empresa, fluxo completo com PDF gerado e cliente falso); dispositivo achado nos 20 PDFs do experimento com PyMuPDF; primeira execução real em produção com custo registrado. | implementado 12/12/2026 (lupalegal c55e4d1, portal com migração 063): 19 testes sem rede; dispositivo achado nos 20 PDFs com PyMuPDF (no 11 a marca d'água "RETIRADO" sai em outra ordem, mesma âncora). Falta a primeira execução em produção (chave no servidor). |

## Exploração dos fluxos estaduais — 03/12/2026

O gráfico (04/12/2026) é de halteres, uma linha por empresa com o ponto do ano anterior e o do ano atual, com escala fixa de 0 a 100% do total da unidade, seleção das empresas na ordem escolhida e o saldo agregado em Demais fornecedores.

Auditores podem ordenar pares unidade–CNPJ pelo ganho de participação no SIGA, pelo valor ou pela quantidade de instrumentos, comparar períodos equivalentes e abrir a composição de cada par.


## Identidade visual do painel — 03/12/2026

**Publicado e validado em 03/12/2026.** Quem faz a triagem deve reconhecer o painel pela marca, identificar a tela atual por ícone e texto e conseguir alternar entre duas apresentações completas, clara e escura. Na Visão geral, a busca no acervo, a data do cálculo, a proporção de cada destaque e o caminho até as filas precisam ser legíveis também no celular. A cor acompanha o rótulo de cada nível.

## Prazos críticos no Painel de Indícios RJ — pedido em 2026-12-03

Status: **publicado** (03/12/2026). O painel ganhou a tela `/painel/prazos`, que responde o que vence, o que venceu, o que não tem vigência lida e o que está inconsistente na origem. A área restrita cobre **todas as pastas do Estado**, com filtro por pasta; a página pública `/prazos` continua no recorte SECTI. Usa só o que o banco já tem: `contratacao_instrumento`, `pncp_contrato`, `siga_extracao` e `empresa_receita`. Não cria tabela, não cria fator e não muda o score.

| # | Requisito | Status |
|---|---|---|
| RF-PRZ-53 | Página `/painel/prazos` com a mesma proteção por link das demais: cartões de vencidos nos últimos 90 dias, até 30, até 60, até 90, sem vigência lida e serviços continuados; filtros de janela, tipo, **pasta** (todas as pastas do Estado, SECTI e vinculadas, só SECTI, vinculada ou pasta estadual), busca, serviço continuado e obra; tabela com situação, instrumento, órgão, objeto, fim, como foi lido e origem | **publicado** — `app/Prazos.php`, `app/Views/painel/prazos.php`, rota em `public/painel/index.php`; prova em `tests/provar_prazos.php` e `tests/provar_painel_http.php` |
| RF-PRZ-54 | Um item por contrato ou ata (entidade + processo + tipo + número), com original e aditivos juntos e o último instrumento com `fim`; sem processo/número, cada ato é um item. Vencidos recentes e futuros em até 90 dias; fim fora da janela não entra na tela; sem vigência lida contada à parte; rescisão publicada fora da conta | **publicado** — `Contratacoes::agruparContratos` + `Prazos::resumo`/`selecionar` |
| RF-PRZ-55 | "Serviço continuado" e "obra" só por frase/categoria explícita do objeto, com selo "texto do objeto"; a página não afirma classificação jurídica e não calcula saldo, medição ou pagamento | **publicado** — `Prazos::servicoContinuado`, `Empresas::categoriaObjeto`; limites no manual, capítulo 25 |
| RF-PRZ-56 | Inconsistências: `fim < assinatura` ou `fim < início` no instrumento que forneceu a vigência, e `DATE(publicacao) < assinatura` no PNCP; cada caso com link para o ato ou para o registro do PNCP | **publicado** — `Prazos::inconsistenciaDatas`, `Prazos::pncpInconsistentes` |
| RF-PRZ-57 | Origem e última carga: data do Diário, edição da Receita, extração e carga do SIGA, coleta do PNCP e hora do cálculo; cache por dia, por edição e por pasta; "Atualizar agora" (`?atualizar=1`) força o recálculo; a página diz que não há promessa de atualização a cada dois minutos | **publicado** — `Prazos::fontes`, `Interno::emCache`, `Prazos::dados` |
| RF-PRZ-58 | Manual atualizado no mesmo commit (capítulo 25, tabela 2.1, apêndices B.5/B.6 e glossário), HTML regenerado, e teste que impede rota/menu fora do manual | **publicado** — `docs/manual-painel.md` v1.7, `app/dados/manual-painel.html`, `tests/test_manual_painel.py` |
| RF-PRZ-59 | Gráfico "Vencimentos por mês" com barras empilhadas por urgência, contagem, legenda, descrição para leitor de tela e rolagem horizontal no celular, calculado no servidor sem JavaScript | **publicado** — `Prazos::porMes`, `app/Views/painel/prazos.php`; prova em `tests/provar_prazos.php` |
| RF-PRZ-60 | Backfill de vigência a partir do texto já guardado: relê `contratacao_instrumento` com `fim` nulo, casa `ato_id`+`ordem`+título, grava só `inicio`/`fim`/`como` quando a data aparece; padrão é medição a seco, `--aplicar` grava em transação, rodar de novo não altera | **publicado** — `tools/doerj_contratacoes.py` (`reprocessar`), `tools/doerj_prazos.py` (rótulos variantes); provas em `tests/test_doerj_contratacoes.py` e `tests/provar_contratacoes_carga.py` |

**Regras.** A página é operacional, não acusatória: data invertida e prazo vencido não são irregularidade. "Sem vigência lida" é ausência de dado, não contrato vigente. A área restrita cobre todas as pastas do Estado (padrão) ou uma pasta escolhida; a pública `/prazos` continua no recorte SECTI. O que não tem fonte — saldo de obra, execução, ofícios, reuniões, providências — fica fora, com o motivo escrito na tela e no manual.

**Backfill (03/12/2026).** A varredura encontrou 20.342 linhas com `fim` nulo; 359 tinham data legível no texto já guardado e foram preenchidas, reduzindo os grupos sem vigência de 16.167 para 15.877. O restante é, em sua maioria, aditivo/apostilamento que não repete o prazo; o vínculo desses acessórios com o contrato original fica para a etapa seguinte, porque exige regra de identidade e teste contra falso vínculo. Nenhuma data existente foi sobrescrita.

## Página de ajuda do Painel de Indícios RJ — pedido em 2026-11-27

Status: **implementado localmente** (28/11/2026), ainda não publicado. O painel (`/painel/`, acesso por link) ganha o **Manual**, que explica os conceitos, as fontes e as regras por trás de cada número, para justificar o trabalho diante de peritos, órgãos de controle e gestores.

| # | Requisito | Status |
|---|---|---|
| RF-MAN-48 | Página `/painel/manual`, só com sessão válida (sem sessão, o mesmo 403 das outras), com sumário no topo e as três figuras; o texto vem de `docs/manual-painel.md` (fonte oficial), sem dado pessoal | **implementado localmente** — `app/Views/painel/manual.php`, `app/dados/manual-painel.html`; prova em `tests/provar_painel_http.php` |
| RF-MAN-49 | Trava de atualização: toda rota, fator de `Empresas::PESOS` e `PESOS_CONTRATO`, última tipologia do catálogo e link do menu do painel tem de aparecer no manual, e o HTML gerado tem de estar em dia; senão o CI falha (regra no `AGENTS.md`) | **implementado localmente** — `tests/test_manual_painel.py` |

## Tomada de contas no Diário — pedido em 2026-11-30

Status: **publicado** (30/11/2026). Pedido do usuário: no painel, localizar o que o DOERJ publicou sobre tomadas de contas — o procedimento que apura responsabilidade quando a prestação de contas é omitida ou reprovada sem regularização, ou quando há irregularidade que cause (ou possa causar) dano ao erário —, com classificação automática por tipo, e cruzar a tomada de contas com empresas (por CNPJ e pelo processo SEI).

| # | Requisito | Status |
|---|---|---|
| RF-TOM-50 | Página `/painel/tomada-de-contas` (mesma proteção por link das outras telas): lista as matérias do acervo (desde 2008) que citam "tomada de contas"/"tomadas de contas", com data, órgão, título do ato, trecho da menção, link para a publicação e classificação automática (instauração, especial, comissão, revogação ou alteração, aviso, contexto); filtros por ano, órgão e tipo; classificação marcada como automática na tela | **implementado localmente** — `app/TomadasContas.php`, `app/Views/painel/tomada-de-contas.php`; prova em `tests/provar_tomadas.php` e `tests/provar_painel_http.php` |
| RF-TOM-51 | Quando uma matéria de tomada de contas cita o CNPJ de uma empresa do painel (pela raiz), a ficha da empresa ganha um nó "tomada de contas" no grafo de relações, com link para a publicação e a lista em texto; casamento só por CNPJ, não por nome | **implementado localmente** — `TomadasContas::daEmpresa`, `app/Views/painel/_grafo.php`, `app/Views/painel/empresa.php` |
| RF-TOM-52 | Cruzar o processo SEI da tomada de contas com órgãos, empresas e contratos: a página mostra o processo ligado à busca por processo do painel e, quando há empresas no processo, lista-as | **implementado localmente** — `TomadasContas::empresasPorProcessos` |

**Regras.** A classificação automática erra para os dois lados e a tela diz isso; o trecho da menção fica ao lado para conferir. O casamento com empresa é só por CNPJ (raiz de 8 dígitos) e, pelo SEI, pelos dígitos do processo — nunca por nome, para não inventar vínculo com homônimo. Como em todo o painel, o texto vem do PDF "sem valor legal"; a prova é a edição oficial.

## Pessoal no Diário — pedido em 2026-11-25

Status: **implementado**, prioridade alta. Pedido do usuário: uma página na área pública para o responsável pelo RH da SECTI ver, todo dia, se o Diário trouxe
publicação de pessoal de interesse da SECTI e das vinculadas.

| # | Requisito | Status |
|---|---|---|
| RF-PES-47 | Página `/pessoal`: as matérias de pessoal (classificação automática) da SECTI, com as subsecretarias, e de cada vinculada numa edição, mais a matéria de outro órgão que nomeia ou exonera em cargo do sistema (`ato_entidade_cargo`); à parte, as de pessoal de órgão de fora que citam a SECTI pelo nome (cessão). Abre na edição mais recente; fita com as 10 últimas edições e o número de cada uma; outra data por calendário; estado vazio que diz se não houve Diário ou se não houve pessoal | **implementado** em 2026-11-25 — `Acervo::pessoalDoDia`, `pessoalPorEdicao`, `pessoalPorEntidade`; prova `tests/provar_pessoal_publico.php` |

**Regras.** Só o que a busca pública já mostra (texto com ID funcional mascarado, RNF-11); nada de `pessoal_decisao`, que é candidato não conferido e guarda o
ID funcional (DP-20). A classificação automática erra para os dois lados e a página diz isso. Marca "DOERJ fácil", sem se apresentar como RH da SECTI.

## Empresas e CNPJ em contratos e licitações — pedido em 2026-11-24

Status: **pendente**, prioridade alta. Pedido do usuário: estruturar os nomes das empresas nos contratos e nas licitações e, depois, obter o CNPJ de cada uma. O uso
final é saber quais empresas contratadas têm os mesmos donos, cruzando o quadro societário da base aberta da Receita.

| # | Requisito | Status |
|---|---|---|
| RF-EMP-40 | Cada instrumento de `/contratos` passa a ter a empresa contratada como dado próprio (nome lido do campo PARTES, sem o órgão contratante), não só o texto de `partes` | **feito localmente** em 2026-11-24 — 97,7% dos instrumentos de 2026 com empresa; gravada em `contratacao_empresa` (migração 035); falta publicar |
| RF-EMP-41 | Cada publicação de `/licitacoes` que nomeia empresa (adjudicação, homologação, dispensa, inexigibilidade, resultado) passa a ter a empresa como dado próprio; edital e aviso sem empresa ficam sem | **feito localmente** em 2026-11-24 — 61,5% das publicações de 2026 com empresa; falta publicar |
| RF-EMP-42 | CNPJ da empresa, quando escrito no extrato: lido, normalizado para 14 dígitos e aceito só com dígitos verificadores válidos | **feito localmente** em 2026-11-24 — 15,4% dos instrumentos de 2026 trazem CNPJ válido; falta publicar |
| RF-EMP-43 | CNPJ da empresa sem CNPJ no extrato: buscado pela razão social na base aberta da Receita; aceito só com correspondência única, marcado como "pela razão social" | **publicado** em 2026-11-24 — 51,9% dos nomes sem CNPJ no texto resolvidos; tabela `empresa_cnpj_razao` |
| RF-EMP-44 | Toda ligação nome → CNPJ guarda a origem (texto do extrato, razão social, conferência manual), para que a página diga de onde veio o número | **publicado** em 2026-11-24 — `origem_cnpj` (texto) e `empresa_cnpj_razao.origem` (razao, manual); a ficha mostra a origem |
| RF-EMP-45 | Dados cadastrais e quadro societário do CNPJ (Receita) e alertas de vínculo entre contratadas: sócio em comum, mesmo endereço/telefone/e-mail (sem contabilidade e coworking), empresa recém-aberta ou com CNAE incompatível, sanção (CEIS/CNEP e impedidos do RJ); exibidos como "vínculo detectado", sem CPF | pendente; depende da DP-22. **Sanções:** SIGA (impedidos do RJ) e CEIS/CNEP da CGU no ar em 25/11/2026 |
| RF-EMP-46 | Página **Empresas** (`/empresas`): relação das empresas com filtros comuns (busca por nome ou CNPJ, órgão, ano, tipo de relação, com ou sem CNPJ) e, ao clicar, a ficha da empresa com tudo o que o DOERJ publicou sobre ela: contratos e aditivos, publicações de licitação, acordos e os demais atos que citam o nome ou o CNPJ, cada item com link para a matéria e o PDF. Interface desenhada com a skill `ui-ux-pro-max`, no padrão visual atual do portal (cores do Governo do RJ, casca de aplicativo). Além das tabelas: ranking, mapa de calor empresa × órgão, linha do tempo de eventos, Gantt de vigências, selos de alerta e grafo de vínculos (lista completa e ordem no STEPS.md, "Visualizações da página `/empresas`") | **publicado** em 2026-11-24 — lista, ranking, mapa de calor, ficha com Gantt, órgãos e linha do tempo; faltam selos de alerta e grafo (fase 5) |

**Regras.** CNPJ de pessoa jurídica é público; CPF de sócio, mesmo mascarado pela Receita, não aparece em página pública (RNF-11). Vínculo em comum é indício para
verificação, nunca afirmação de irregularidade, e a interface diz isso. Correspondência ambígua pela razão social fica sem CNPJ, à espera de conferência.

**Critérios de aceitação.** (1) Testes com textos reais de extratos cobrindo: contratada com e sem CNPJ, CNPJ com OCR errado (dígito verificador inválido), duas
partes privadas, órgão como contratado (convênio entre entes). (2) Cobertura medida e registrada no STEPS: quantos instrumentos com empresa lida, com CNPJ do texto, com
CNPJ pela razão social, sem CNPJ. (3) Uma amostra conferida à mão contra o PDF.

## Observatório de decisões públicas — 2026-10-23

**Autorizado; em andamento.** O [roadmap](docs/roadmap-observatorio.md) consolida
todas as frentes aprovadas: confiabilidade, dossiês, fomento, acompanhamento,
programas, entidades, parcerias, território, revisão interna, dados reproduzíveis
e assistente fundamentado. Critérios de aceite e dependências constam por fase.
Primeira entrega: cobertura observada, metodologia, dossiê exato de processo e
consulta de fomento. Publicação, execução e impacto permanecem conceitos distintos.

## Créditos responsivos e exportação — 2026-10-22

**Prioridade alta; implementado localmente.** `/creditos` mantém tabelas no desktop
e oferece cards com campos identificados no celular. Cada tabela pode ser baixada
em CSV e Excel (.xlsx), incluindo o recorte anual ou os filtros correspondentes.
Critérios: valores completos nos arquivos; nulos distintos de zero; status e ressalva de PDF
sem valor legal; texto não executado como fórmula; navegação por teclado e
ausência de transbordamento da página a 320px. Desenho aprovado em
`docs/superpowers/specs/2026-10-22-creditos-responsivo-exportacao-design.md`.

## Auditoria de pessoal da SECTI — 2026-10-19

**Evolução solicitada:** observatório de nomeações e exonerações desde 2026,
acessível pela página da SECTI e protegido pelo acesso da área interna.
Especificação proposta em
`docs/superpowers/specs/2026-10-19-observatorio-pessoal-design.md`.
Decisões estruturadas e conferidas são a unidade dos novos indicadores.

**Prioridade alta; em andamento.** Reproduzir os indicadores de pessoal a partir
do DOERJ, com data da publicação, página, identificador da matéria e fonte.
Os números informados de 162 comissionados, 129 exonerados e 33 posteriormente
nomeados são hipóteses a verificar, e não critérios de ajuste do resultado.
Matérias, movimentos, pessoas distintas e quadro ocupado são medidas diferentes.
Atos mistos devem ser conferidos por decisão e órgão do cargo; os anexos,
transferências, retificações e atos tornados sem efeito precisam de tratamento
explícito. Pendentes: data de referência do quadro inicial e demonstração nominal
dos três números. Critério de aceitação: cada conclusão pode ser reconstituída
na fonte; cobertura e casos não resolvidos são declarados no relatório.

**Versão:** 0.3, de 2026-09-24
**O que mudou da 0.2:** a importação completa passa a ser planejada para rodar
automaticamente na HostGator, com publicação direta e sem revisão prévia.

**O que mudou da 0.1:** o produto deixou de ser um portal de normas genérico.
Ganhou um recorte — ciência, pesquisa e inovação — e um público que inclui a
gestão da SECTI-RJ, a alta gestão do Estado e os órgãos de controle.

---

## 1. O que é e para quem

Um lugar onde se enxerga o que o Estado do Rio de Janeiro decidiu, gastou e
entregou em ciência, pesquisa e inovação, a partir do que ele próprio publicou
no Diário Oficial.

O Diário é público e quase inacessível: para ler um ato é preciso saber o dia da
publicação, abrir o PDF e procurar. Quem não sabe a data não acha. E ninguém
consegue olhar dois anos de uma pasta e dizer o que foi feito.

### Três lentes sobre o mesmo acervo

| # | Lente | Para quê |
|---|---|---|
| 1 | **CT&I em todas as pastas** | ciência, tecnologia e inovação não acontecem só na SECTI. Saúde, Educação, Ambiente e Fazenda decidem sobre CT&I o tempo todo, e hoje ninguém vê isso junto |
| 2 | **Histórico da SECTI-RJ** | a gestão atual precisa saber o que foi feito antes dela, e a sociedade precisa poder conferir |
| 3 | **Cada vinculada no seu espaço** | FAPERJ, UERJ, UENF, CECIERJ e FAETEC publicam sob o nome da secretaria. Hoje viram um balaio só |

A lente 1 é a que dá insumo para decisão: mostra onde o Estado já investe em
CT&I fora da SECTI, e portanto onde há parceria possível e onde há sobreposição.

### Quem usa

| Perfil | O que quer |
|---|---|
| Gestão da SECTI | o que a pasta fez, quanto custou, e o que as outras pastas fazem em CT&I |
| Governador e alta gestão | resultado da pasta em números, sem depender de relatório produzido pela própria pasta |
| Órgãos de controle (TCE, CGE, MP) | rastrear um contrato ou um programa do início ao fim, pela fonte oficial |
| Pesquisador e universidade | editais, bolsas, fomento, e o que mudou nas regras |
| Servidor do Estado | a norma que rege o que ele executa hoje |
| Jornalista e sociedade | o que foi decidido, quanto custou, e se foi entregue |
| Cidadão | entender uma regra que o afeta, sem vocabulário jurídico |
| Fornecedor do Estado | editais, prazos e normas de contratação |

Vale o mesmo princípio do Mapa de CT&I: **escreva para o porteiro e para o
doutor.** Quem chega sabendo o número do decreto acha rápido. Quem chega sabendo
só o assunto também.

---

## 2. Requisitos funcionais

**Códigos.** Todo requisito tem a forma `RF-<ÁREA>-<n>` (`RNF-<n>` e `DP-<n>` seguem como estão). Os antigos sem área
ganharam prefixo em 18/12/2026 e **mantiveram o número**, para que commits e conversas anteriores continuem
achados: `RF-53` é `RF-PRZ-53`. Áreas desta renomeação: COL (coleta e base), LEN (lentes), NUM (números e execução),
APR (apresentação), EMP (empresas e CNPJ), PES (pessoal), MAN (manual do painel), TOM (tomada de contas), PRZ
(prazos) e SEC (portal e seção SECTI). Havia dois `RF-60`: o de prazos é `RF-PRZ-60` e o da seção SECTI, `RF-SEC-60`.
Requisito novo entra numa área que já existe ou numa nova, nunca sem área. `RF-004`, `RF-005` e semelhantes, com três
dígitos, são códigos do artigo da CGE-RJ, não deste projeto.

### Coleta e base

| # | Requisito | Status |
|---|---|---|
| RF-COL-01 | Baixar o PDF do DOERJ Poder Executivo de uma data | **implementado** |
| RF-COL-02 | Baixar um intervalo de datas, para recompor o acervo | **implementado** |
| RF-COL-03 | Rodar sozinho todo dia útil | **implementado** |
| RF-COL-04 | Não gravar arquivo vazio nem dar sucesso falso | **implementado** |
| RF-COL-05 | ~~Guardar o PDF~~ — guardar o endereço e a impressão digital | revisto |
| RF-COL-06 | Extrair o texto do PDF | **implementado** |
| RF-COL-07 | Separar o Diário em matérias | **implementado** |
| RF-COL-08 | Identificar tipo, número, data e órgão | **implementado** |
| RF-COL-09 | Extrair a ementa | parcial — deduzida, e marcada como tal |
| RF-COL-10 | Banco com busca por texto | **implementado** |
| RF-COL-11 | Ligar um ato ao que ele altera ou revoga | parcial — o declarado, com parcial x total |
| RF-COL-12 | Busca por número, data, órgão e assunto | pendente |
| RF-COL-18 | Achar o ato pelo número do processo em qualquer grafia (SEI com ou sem prefixo, hífen ou espaço; antigo com ou sem hífen e ponto), sem trazer processo parecido | **publicado em 21/12/2026** — `tests/provar_busca_processo.php`; número pela metade continua literal |
| RF-COL-14 | Dizer de onde veio e quando foi coletado | pendente |
| RF-COL-16 | Dizer que o PDF não tem valor legal | **implementado** — aviso acima do texto de cada ato (DP-07) |
| RF-COL-17 | Identificar a vinculada que publicou | **implementado** |
| RF-COL-30 | Mascarar CPF, documento de identidade e ID funcional antes de gravar | **implementado** — ID funcional desde 2026-09-27 (DP-16); a contagem por matéria vai para `atos.documentos_ocultados` (DP-17) |
| RF-COL-33 | Ocultar endereço de pessoa natural em auto de infração | **implementado** |
| RF-COL-31 | Não ser indexado por buscador | **implementado** — falta subir |
| RF-COL-32 | Ler a capa e registrar quem comandava cada pasta em cada data | **implementado** |
| RF-COL-34 | Baixar, extrair, classificar e carregar novas edições automaticamente no banco publicado | **implementado** — cron da HostGator, dias úteis às 09:15 de Brasília |

**RF-COL-17 existe porque o Diário esconde a autoria.** FAPERJ, UERJ, UENF, CECIERJ
e FAETEC publicam sob "Secretaria de Estado de Ciência, Tecnologia e Inovação".
Sem separar, não há como dar a cada uma o seu espaço.

**RF-COL-30 e RF-COL-31 andam juntos, e o motivo é o mesmo.**

O Diário é publicação oficial e o CPF está lá, à vista. A diferença é o que
acontece depois: um PDF por dia, que exige saber a data, é uma coisa. Um acervo
de anos com busca por texto é outra — o mesmo dado passa a permitir montar o
histórico de uma pessoa em segundos. Indexado por buscador, vira terceira coisa.

A LGPD trata dessa diferença. Publicidade legal não autoriza reuso ilimitado.
E a finalidade deste projeto é transparência sobre **o que o Estado decidiu e
gastou** — para isso o CPF de ninguém é necessário.

O nome do servidor fica. Nomeação e exoneração são atos públicos, e esconder o
nome esvaziaria a transparência que motiva o projeto. Sai o documento, que não
acrescenta nada à fiscalização e acrescenta tudo ao risco.

**O mascaramento acontece na extração, antes de gravar.** O banco nunca vê o
número. Mascarar na tela deixaria o dado no banco, no backup e no dump, e
bastaria uma consulta mal feita para ele reaparecer. O que não se guarda não
vaza. O PDF original continua no IOERJ, com tudo, para quem tiver base legal.

Medido em 8 edições de 2010 a 2026: **1.249 documentos ocultados** em 2.012
matérias. O próprio IOERJ já publica parte dos CPFs mascarados — `041.XXX.127-96`
— o que mostra que a direção é a mesma.

**RF-COL-33 e a linha que ele traça.** Auto de infração traz nome, CPF e endereço
de casa. Fiscalização ambiental e de trânsito não é objeto deste portal, então o
endereço residencial não precisa ficar fácil de achar aqui — ele continua no PDF
do IOERJ, para quem tiver necessidade legítima.

Mas **endereço de empresa fica.** A LGPD protege pessoa natural, e autuação
contra empresa é exatamente o que o portal existe para mostrar: esconder onde
fica a fábrica autuada protegeria quem não precisa de proteção. O documento ao
lado do nome diz o que é — CNPJ é empresa, CPF é pessoa — e quando aparecem os
dois vale o mais protetivo.

Medido nas 8 edições: 91 endereços de pessoa ocultados, 11 de pessoa jurídica
preservados. Entre eles, a Prefeitura de Itaboraí autuada pelo INEA.

E fora de auto de infração o endereço nunca sai: ali "ENDEREÇO:" é onde se
entrega proposta de licitação ou onde é a sessão, e apagar isso tiraria do
portal informação que ele existe para mostrar. São 33 casos no corpus.

**Sobre o RF-COL-31, uma ressalva honesta:** `robots.txt` é pedido, não cadeado.
Buscador que respeita a convenção obedece; raspador determinado não. A medida
que vale mais é o cabeçalho `X-Robots-Tag: noindex`, e nem ele impede quem não
quiser obedecer. Não indexar reduz alcance; não é proteção.

### As três lentes

| # | Requisito | Status |
|---|---|---|
| RF-LEN-18 | Classificar cada matéria por tema de CT&I | pendente |
| RF-LEN-19 | Lente 1: CT&I de todas as pastas, num lugar só | pendente |
| RF-LEN-20 | Lente 2: linha do tempo da SECTI e do seu sistema | pendente |
| RF-LEN-21 | Lente 3: espaço próprio e pesquisável por vinculada | pendente |
| RF-LEN-22 | Busca que funciona em qualquer das três lentes | pendente |

**RF-LEN-18 tem uma armadilha medida, não suposta.** 17% das matérias mencionam
termo de CT&I, mas **"pesquisa de preços" é licitação, não ciência**. A
classificação precisa de exclusões explícitas, e o que for classificado por
regra automática tem que dizer que foi.

### Números, custo e execução

| # | Requisito | Status |
|---|---|---|
| RF-NUM-23 | Extrair valor em R$ de cada matéria que traga um | pendente |
| RF-NUM-24 | Extrair processo SEI, contrato e vigência | pendente |
| RF-NUM-25 | Ler os anexos de crédito suplementar: programa de trabalho, natureza de despesa, fonte e valor | pendente |
| RF-NUM-26 | Ligar atos do mesmo processo SEI numa linha do tempo | pendente |
| RF-NUM-27 | Mostrar, por pasta e por período, como o dinheiro se reparte entre folha, custeio, investimento e repasse a terceiro setor | pendente |
| RF-NUM-28 | Comparar o que foi orçado com o que foi entregue | pendente |

**O que foi medido, e sustenta esses requisitos:**

| Sinal | Presença em 850 matérias |
|---|---|
| Valor em R$ | 26% — 803 valores, somando R$ 3,2 bilhões em três dias |
| Processo SEI | **91%** |
| Número de contrato | 10% |
| Prazo ou vigência | 13% |
| Natureza de despesa | só nos decretos de crédito suplementar, e ali em peso |

O processo SEI em 91% das matérias é o achado que viabiliza o RF-NUM-26: é a chave
que liga o edital, o contrato, o aditivo e o pagamento do mesmo objeto.

**RF-NUM-27 responde a uma pergunta que hoje se responde de ouvido.** A suspeita é
que a maior parte do orçamento vai para folha e material, e quase nada para
projeto e ação voltada à sociedade. Os códigos de natureza de despesa permitem
medir isso em vez de supor:

| Código | O que é |
|---|---|
| `3190` | pessoal e encargos — a folha |
| `3390` | outras despesas correntes — material e serviço |
| `4490` | investimento |
| `3350` e `4450` | repasse a instituição sem fins lucrativos, onde mora boa parte do projeto com a sociedade |

Os códigos aparecem nos anexos dos decretos de crédito suplementar, junto do
programa de trabalho e da fonte. **Casar cada código com o seu valor exige ler a
tabela pela geometria da página**, e não por expressão regular: no texto
achatado, o código e o R$ ficam em pedaços distantes um do outro.

### Apresentação

| # | Requisito | Status |
|---|---|---|
| RF-APR-13 | Página de cada ato, com link para o PDF de origem | pendente |
| RF-APR-15 | Endereço fixo por ato, que não quebra com o tempo | **implementado** |
| RF-APR-29 | Os números aparecem como parte natural da consulta, e não como painel à parte com nome de inteligência | pendente |

**Sobre o RF-APR-29.** A capacidade analítica é a parte mais valiosa da ferramenta,
e é justamente por isso que ela não se anuncia. Um portal de transparência que
se apresenta como instrumento de inteligência convida a ser lido como
instrumento político — e aí perde as duas coisas: a confiança de quem consulta e
a serventia para quem decide.

O caminho é o oposto. Cada ato mostra o seu valor, o seu processo e o seu
histórico como informação comum. As somas aparecem onde fazem sentido: por
pasta, por período, por programa. Quem precisa do panorama chega nele navegando,
e não clicando num botão chamado "análise".

Isso não esconde nada. Tudo que a ferramenta mostra é publicação oficial, e a
origem de cada número fica a um clique.

---

## 3. Requisitos não funcionais

| # | Requisito | Por quê | Status |
|---|---|---|---|
| RNF-01 | Educado com o servidor de origem | é site de governo, e derrubá-lo encerra o projeto | **implementado** |
| RNF-02 | Idempotente | cron repete, e vai repetir | **implementado** |
| RNF-03 | Log que diz o que aconteceu de verdade | ver RF-COL-04 | **implementado** |
| RNF-04 | Nenhuma credencial no repositório | regra do projeto | **implementado** |
| RNF-05 | Acessível, WCAG 2.1 AA | é serviço público | pendente |
| RNF-06 | Abre em conexão ruim e em telefone modesto | idem | pendente |
| RNF-07 | Roda na hospedagem que já existe | custo | domínio de pé em `doerj.rio` (antes `doerj.fanara.com.br`) |
| RNF-08 | Falha de coleta avisa alguém | um mês sem coletar só se descobre tarde | parcial |
| RNF-09 | Todo número mostra de qual ato saiu | ver abaixo | pendente |
| RNF-10 | O que foi deduzido por regra automática aparece marcado | proveniência não é enfeite | parcial |
| RNF-11 | Nenhum CPF, documento de identidade, ID funcional ou endereço residencial no banco | LGPD, e minimização: o que não se guarda não vaza | **implementado** | **Exceção (DP-20, 2026-10-20):** o observatório de pessoal, área restrita de trabalho, guarda o ID funcional em tabelas próprias (`pessoal_*`); CPF, RG e endereço continuam proibidos.
| RNF-12 | `robots.txt`, `<meta robots>` e `X-Robots-Tag` recusando indexação | mesma razão do RNF-11 | **implementado** — falta subir |
| RNF-13 | Uma execução automática não concorre com outra e mantém backup anterior à carga | cron escreve em produção sem operador | **implementado** — trava exclusiva, backup gzip antes da carga e estado atômico |
| RNF-14 | A busca pública não ordena o acervo em arquivo temporário: cada ordem (data, espécie, órgão, status) vem do seu índice (migrações 074 e 076) e a lista vai até a página 500 (`Acervo::MAX_PAGINAS`); depois dela, `/busca` dá 404 explicando como filtrar | o disco temporário do MySQL da hospedagem é dividido e enchia com o robô da Meta pedindo a página 44 mil (66 erros em 17/12/2026) | **implementado em 17/12/2026** |

**RNF-09 é o que separa esta ferramenta de uma planilha.** Se a tela diz que a
SECTI aplicou determinado valor num programa, tem que haver o caminho até o
decreto que publicou aquele número. Sem isso, quem for questionado por um órgão
de controle não tem como responder, e a ferramenta vira passivo em vez de ativo.

---

## 4. Critérios de aceitação por fase

| Fase | Passa quando | Estado |
|---|---|---|
| 1 | Baixa o PDF de uma data e recusa data inválida | passou em 2026-09-22 |
| 2 | O mesmo, rodando no GitHub Actions | passou em 2026-09-22 |
| 3 | Decidido onde o acervo mora | só texto, PDF por referência |
| 4 | De um Diário de verdade saem as matérias | 850 matérias, 3 edições |
| 5 | Banco carregado, busca devolve o ato certo | **concluída** — API JSON só leitura em `/api/v1/atos` |
| 6 | Classificação temática conferida à mão contra o PDF | pendente |
| 7 | As três lentes respondem | pendente |
| 8 | Valores casados com natureza de despesa, cada número mostrando sua origem | pendente |
| 9 | O cron publica uma edição nova, repete sem duplicar e deixa backup e log verificáveis | **implementado** — 24/09/2026 importado duas vezes sem alterar as contagens; backup gzip conferido |

---

## 5. Fora de escopo

- Poder Legislativo e Judiciário. Só o Executivo.
- Municípios.
- Consolidação de texto — mostrar a norma já com as alterações aplicadas. É
  trabalho jurídico, não de software.
- Qualquer coisa que pareça aconselhamento jurídico.
- **Execução orçamentária completa.** Ver o limite abaixo.

### O limite honesto da parte orçamentária

O Diário publica **movimentação**, e não o orçamento inteiro. Crédito
suplementar, contrato, empenho e repasse aparecem; a Lei Orçamentária Anual e a
execução consolidada vivem no SIAFE-Rio e no portal da Transparência.

Então a ferramenta responde bem **"para onde o dinheiro se moveu, e em favor de
quê"**, e não responde **"quanto a pasta gastou no ano"**.

Isso precisa estar escrito na tela, e não só aqui. Um número que parece ser o
total e não é, lido por um órgão de controle, custa mais caro que número nenhum.

Se a pergunta do total for necessária, o caminho é cruzar com a Transparência:
outra fonte, outra fase, outra decisão.

### Uma coisa que NÃO está fora de escopo

Dizer que o PDF coletado **não tem valor legal**. O próprio IOERJ nomeia o
arquivo `Nao_Possui_Valor_Legal_*.pdf`. Um portal que apresente esse texto como
se fosse a publicação oficial engana quem o usa para decidir. É o RF-COL-16.

---

## 6. Dúvidas e decisões pendentes

Estão em [STEPS.md](STEPS.md), na seção do mesmo nome, para não haver duas
listas divergindo.
# Contratos e licitações — extensão aprovada em 23/10/2026

Status: implementado e validado localmente; implantação pendente, prioridade alta. Duas páginas públicas `/contratos` e `/licitacoes`, com recorte inicial SECTI, vinculadas selecionáveis, indicadores, gráficos acessíveis e fontes. Contratos incluem original/aditivos e vigência não lida; agrupam por entidade, processo e número do instrumento. Licitações incluem as fases identificadas nas publicações, com agrupamento por processo e classificação automática identificada. A planilha de transição não é fonte das páginas. Critérios e limites: `docs/superpowers/specs/2026-10-23-contratos-licitacoes-design.md`.


## Radar de TAC (/tac)

Status: implementado e provado localmente; publicação pendente. Prioridade alta. Mostra os termos de ajustamento de conduta em que a SECTI ou uma vinculada é parte, ou que um ato do sistema cumpre, num radar (setor = entidade, anel = idade) com tabela equivalente. Toda matéria candidata sem curadoria aparece como "a conferir"; as descartadas ficam visíveis com o motivo. Critério de aceitação: nenhuma candidata some sem classificação explícita.

## Portal genérico e seção SECTI (/transparencia/secti) — 2026-12-04

Status: implementado e provado localmente; publicação pendente.

| ID | Requisito |
|---|---|
| RF-SEC-60 | `/licitacoes`, `/contratos`, `/empresas` e `/prazos` cobrem o governo inteiro (recorte padrão `governo`). O filtro de órgão oferece "Todo o governo", cada pasta do Estado e as opções da SECTI. |
| RF-SEC-61 | A seção `/transparencia/secti` repete essas quatro consultas com recorte padrão `sistema` (SECTI e vinculadas) e filtro restrito a `sistema` e às entidades. A ficha `/empresas/{cnpj}` é única. |
| RF-SEC-62 | Acordos, crédito suplementar (com `/{id}`, `?csv=` e `?exportar=`), Radar de TAC e Pessoal existem só para a SECTI, em `/transparencia/secti/...`. Os endereços antigos (`/acordos`, `/creditos`, `/tac`, `/pessoal`, `/secti`, `/secti/*`) respondem 301 direto ao novo, com caminho e query. |
| RF-SEC-63 | `/transparencia/secti` tem busca grande restrita ao sistema SECTI (`/busca?cti=1`) e um cartão por módulo; `/transparencia/secti/historico` guarda o histórico desde 2019, "O sistema da SECTI" e o recorte de CT&I. A home não trata a SECTI como foco. |
| RF-SEC-64 | O menu tem exatamente um item com `aria-current` por página; o grupo Pasta tem um item só, "SECTI", marcado na seção e em toda subpágina dela, e a trilha das subpáginas é DOERJ fácil, Pasta, SECTI (com link) e o título. `/contratos` no governo não pode carregar todos os textos em memória. |
| RF-SEC-65 | `/ploa` mostra o PLOA (projeto de lei orçamentária) do ano escolhido (padrão: o mais recente) por pasta: aviso de que é projeto de lei, previsto e não gasto, com a fonte; total, Tesouro e outras fontes; barras empilhadas por órgão do Poder Executivo; demais poderes e Reserva de Contingência em bloco à parte; tabela por poder com as UOs de cada órgão e a nota nos órgãos em que a soma das UOs passa do total. O comparativo com o ano anterior e a série histórica (total por ano e valor por órgão em cada ano, com variação e "—" onde o órgão não existia, sempre com a nota de valores nominais e de projeto de lei) só existem com dois ou mais anos de dados. Sem banco, a partir de `app/dados/ploa-AAAA.json`; nenhum ano é fixo no código. |
| RF-SEC-65a | Nos anos com `app/dados/ploa-AAAA-etapas.json`, `/ploa` compara os totais do Estado entre a proposta e a etapa mais recente (despesa total, fiscal e seguridade; receita bruta, deduções e líquida; déficit; diferença), com fontes oficiais clicáveis e a situação. O valor aprovado nunca é chamado de LOA sancionada, e a página e a da SECTI dizem que os valores por órgão e UO ainda são da proposta enquanto não houver anexo oficial. O aviso "pode mudar na votação" fica nos anos sem esse arquivo. |
| RF-SEC-66 | `/transparencia/secti/ploa` mostra o órgão 40000 e as nove UOs, a função 19 (Ciência e Tecnologia, com a soma das unidades conferida) e o mínimo constitucional de 2% da FAPERJ, a partir de `app/dados/ploa-AAAA-secti.json`, e o comparativo entre anos quando há dois ou mais. |

## Receita e benefícios — 15/12/2026

RF-BEN-7 (P1, concluído) — cobertura: carga local pronta em 15/12/2026 (22.792 empresas com matriz, 6.957 vínculos,
11.518 detalhes; 2 raízes sem matriz), sócios conferidos em produção (21.288 raízes, 49.868 linhas); envio feito em
uma conexão: 22.792 empresas, 6.957 vínculos e 11.518 detalhes, edição 2026-10; os 1.706 raízes de benefício estão no
cadastro. Ficha restrita: a raiz 00074569 (só de benefício) abriu 200 com a seção de benefícios, o nó no grafo e o nó
no JSON; acesso temporário revogado. Atualização periódica: CODIN agendada no `doerj_cron.py` via
`tools/doerj_beneficios.py`; SEFAZ-RJ depende de navegador e de execução local com `--navegador`.

## Inexigibilidade em série (caso Empresa A) — 15/12/2026

Origem e medições: `docs/indicios/casos/empresa_a.md`.

RF-INX-1 (P1) — a extração do Diário reconhece o despacho de inexigibilidade (e de dispensa) que **declara** e depois autoriza
("DECLARO a Inexigibilidade … e AUTORIZO a contratação"), e liga a empresa favorecida ao ato. Aceite: os três atos da Empresa A
(11/12/2025, 26/02/2026) ganham a empresa com a raiz 11222333; os 205 atos com "declaro a inexigibilidade" do acervo são
reprocessados e o número dos que ganham empresa é registrado.

RF-INX-2 (P1) — alerta "inexigibilidade em série", **fora do score**: fornecedor contratado por inexigibilidade no SIGA em 2 ou mais
unidades dentro de 180 dias, somando R$ 5 milhões ou mais na janela, exceto ente público, empresa pública ou de economia mista
(natureza 1xxx, 2011, 2038) e CNAE de serviço regulado (divisões 35, 36, 37, 38, 53, 61, 64, 65, 66, 84). Mostra ao lado, sem
pontuar, os reforços: CNAE 82.30 (eventos), objeto de curso/vaga ou de evento/patrocínio, sede fora do RJ, capital abaixo de 5% do
maior contrato (natureza 2xxx). Aparece no bloco de inexigibilidade da ficha do painel e numa lista própria do painel, ordenada pelo
valor da janela, com a apuração já publicada no Diário (tomada de contas) ao lado. Nunca na ficha pública. Aceite: Empresa A, Empresa B
do Brasil e Empresa E estão na lista; luz, água e Correios não.

RF-INX-3 (P1) — CNAEs secundários: a carga da Receita (`tools/receita_vinculos.py` e o carregador do servidor) passa a levar, por raiz,
o CNAE principal da matriz e os CNAEs (principal e secundários) de todos os estabelecimentos, numa tabela própria. Aceite: as raízes
11222333, 10614200 e 42649950 têm 85xx, 85xx e 75xx entre os secundários.

RF-INX-4 (P1) — alerta "contrato fora do ramo principal", **fora do score**: para fornecedor sociedade empresária (natureza 2xxx), os
contratos do SIGA desde 2021 são classificados em 9 categorias de objeto (padrões de `docs/indicios/casos/imprensa-2026-12.md`); quando a
soma de uma categoria for de R$ 1 milhão ou mais e o CNAE principal não for compatível com ela, mas um secundário for, a ficha do painel
mostra o alerta (categoria, valor, CNAE principal e o secundário que cobre). Aparece também como reforço na lista de inexigibilidade em
série e numa lista própria do painel, ordenada pelo valor. Aceite: Empresa C, Empresa A e Empresa B marcados.

### Preço por unidade nas contratações diretas (casos Empresa A e SERGB) — 15/12/2026

Medido em 15/12/2026: dos 3.252 despachos de inexigibilidade publicados desde 2023, 113 trazem a quantidade comprada (vagas 66,
inscrições 9, licenças 5, horas 30, que é carga horária e não conta) e 107 trazem também o valor. Os casos grandes de curso estão
todos aí.

RF-PU-1 (P1) — o leitor de contratações extrai, do despacho de dispensa ou de inexigibilidade, a quantidade comprada, a unidade
(vaga, inscrição, participante, aluno, licença, assinatura, matrícula, bolsa) e o valor total. Quando o despacho dá itens e um total
("1.500 vagas para cada um dos quatro cursos, totalizando 6.000 vagas pagas"), vale o total pago, não a bonificação nem o item. Fica
de fora o que não é unidade comprada (horas, vagas de garagem) e o que for ambíguo (duas quantidades diferentes da mesma unidade sem
um total). Aceite: os dois despachos da Empresa A com quantidade e valor certos (números no teste);
Empresa B/SERGB mai/2024 = 800 vagas.

RF-PU-2 (P1) — alerta "salto de preço por unidade", fora do score: o mesmo fornecedor, na mesma unidade de medida, recebe em até 365
dias um despacho de R$ 1 milhão ou mais com preço por unidade 2 vezes ou mais o menor preço anterior dele. Aceite: Empresa A em 26/02/2026
(R$ 2.115 para R$ 9.265 por vaga, 4,4 vezes).
Calibragem de 15/12/2026 (medida em produção, itens do SIGA carregados): a regra sem filtro marcava 2.337 saltos e a Empresa A ficava em 1.776º,
por ruído de item de quantidade 1 (contrato global "1 serviço") e de ente público (Correios). Agora o salto só conta quando a linha atual
tem 100 unidades ou mais e o fornecedor é privado (natureza 2xxx, exceto 2011 e 2038, como em inexigibilidade em série), e a lista sai por
excesso, (preço - preço anterior) x quantidade, decrescente. Medido: 35 linhas em 16 raízes, a Empresa A em 8º, com Empresa C, Empresa I e
Empresa H no topo. O mesmo filtro de fornecedor privado vale para o preço igual (RF-PU-3: 177 grupos com 2 raízes privadas), ordenado pelo
maior valor do grupo. Cache `preco-unidade-3`.

RF-PU-3 (P2) — alerta "mesmo preço em fornecedores diferentes", fora do score: dois ou mais fornecedores (raízes diferentes) com o
mesmo preço por unidade, ao centavo, em despachos de 100 unidades ou mais.

RF-PU-4 (P1) — a ficha da empresa mostra a tabela dos despachos com preço por unidade (data, órgão, quantidade, unidade, valor,
preço por unidade, link para o ato) e o alerta do RF-PU-2. A página "Alertas de contratação" ganha a seção de preço por unidade:
saltos, preços iguais e os maiores preços por unidade em compras de 100 unidades ou mais, com a mediana de cada unidade como
referência.

RF-PU-5 (P2) — a mesma extração vale para o extrato do contrato (`contratacao_instrumento`, objeto e valor), mas só para compra de
capacitação ou evento: o objeto cita capacitação, curso, seminário, treinamento, congresso, evento, inexigibilidade ou dispensa; a
unidade é vaga, inscrição, participante, aluno ou matrícula; ficam de fora aditivo, prorrogação, alteração, locação e concurso
público. Medido em 15/12/2026: 143 extratos desde 2023 trazem quantidade no objeto, 117 com valor, e quase todos os de R$ 1 milhão
ou mais são ruído (vagas de garagem em locação, vagas de concurso, bolsas de sangue, licenças de vários itens). Extrato e despacho do
mesmo processo SEI contam uma vez só (vale o despacho). Ganho esperado pequeno: o extrato da Empresa B de mai/2024 (800 inscrições) é o
único dos casos conhecidos que existe; os contratos de ago/2024 e jun/2025 (Empresa B e Empresa D, 7.200 por R$ 6.120.000,00) não têm extrato
publicado que o leitor tenha encontrado.

RF-PU-6 (P1) — carregar os itens dos contratos do SIGA (`ITENS_CONTRATOS.CSV`, dentro do `CONTRATOS.zip` que o coletor do SIGA já
baixa; 346 mil linhas) em `siga_item`, e calcular `siga_item_preco` (mediana do Estado por item de catálogo e ano). Os itens viram a
fonte principal do preço por unidade: quantidade e valor unitário do próprio contrato, com o código do item no catálogo. Despacho e
extrato do Diário ficam para o que não estiver no SIGA. Aceite (conferido em 15/12/2026 no arquivo de 14/12/2026): Empresa B/SERGB ago/2024 e
Empresa D/SERGB jun/2025, item 92401, 7.200 a R$ 850,00 (preço igual); Empresa A/SEGOV dez/2025, item 73478, 6.000 a R$ 2.115,00; Empresa A/SETRAB
fev/2026, item 73478, 1.000 a R$ 2.115,00, e item 123751, 1.000 a R$ 4.000,00; Empresa A/SEGOV fev/2026, item 73478, 2.158 a R$ 9.265,32
(salto de 4,38 vezes). Também entra o alerta "acima da mediana do Estado": item de catálogo com 5 ou mais compras no ano, preço 3 vezes
ou mais a mediana e excesso de R$ 1 milhão ou mais.

### Método de leitura de casos, automatizado (docs/indicios/metodo.md) — 15/12/2026

Decisão do usuário (15/12/2026): o meio-termo entre "não afirmar sem evidência" e "nada aparece" vira um método escrito, e o método
não fica no papel: é executado pelo sistema, registrado e relatado em período fixo.

RF-MET-1 (P1) — achado em quatro partes: todo fator do score e todo alerta de contexto de um fornecedor é apresentado como achado com
fato (números, data, link da fonte), raridade (N de M fornecedores privados com contrato desde 2019, recalculada a cada execução),
explicações legítimas e documento que decide (de `Empresas::ROTEIRO` ou do roteiro dos alertas) e família. Achado sem as quatro partes
não é publicado; um teste confere.

RF-MET-2 (P1) — famílias e graus conforme as seções 2 e 3 do método: anotação (raridade acima de 10% ou coincidência isolada de
datas), pista (10% ou menos), padrão (pistas de 3 ou mais famílias no mesmo fornecedor em 24 meses), com a data em que virou padrão.
Um teste confere que todo fator e todo alerta têm família.
Calibragem de 15/12/2026 (primeira execução em produção: 86 padrões, Empresa A em 27/02/2026 e Empresa B em 30/12/2024): (1) o universo e os achados
excluem ente público e estatal (natureza 1xxx, 2011, 2038) e serviço regulado (CNAE principal nas divisões 35, 36, 37, 38, 53, 61, 64,
65, 66, 84), pela mesma regra da inexigibilidade em série (`Empresas::rotinaInexigibilidade`); tirou 12 dos 86 (Correios, CEDAE, CEG,
Light, Oi); (2) a janela de 24 meses passa a usar também `ate`, a data da última evidência do achado (último contrato ou despacho da
categoria, do salto, da série; fator sem data vale até hoje): o fornecedor é padrão na data d se 3 ou mais famílias têm pista com
`desde` <= d <= `ate` + 24 meses, e padrao_desde é a menor d; sem isso a Empresa C (sinais desde 11/2021, contratos até 2024) nunca
virava padrão; achado sem `desde` usa a primeira observação no histórico, e a ficha avisa "data da primeira observação (o fator não
tem data na fonte)"; `--reconstruir --refazer` apaga as linhas reconstruídas antes de reconstruir.
Extensão de 16/12/2026 (decisão do usuário): a leitura por empresa passa a avaliar também fundação privada (3069) e associação privada (3999), que a leitura por órgão já contava no total e nunca no numerador do sinal "fornecedores". Para elas não valem `capital_irrisorio`, `porte_contratado` e `socio_perto_contrato`, e `fora_do_ramo` e `heterogeneo` só valem com CNAE fora da divisão 94; os achados de modalidade ganham a explicação de fundação de apoio, parceria com OSC e contrato de gestão. O score por empresa e as listas do painel não mudam; a cobertura dos fatores e as limitações estão no método (seção 2).

RF-MET-3 (P1) — família "contradição": (a) porte declarado contra valor contratado, a partir de `Empresas::capacidadeEconomica`
(medido em 15/12/2026: 365 dos 8.327 fornecedores privados com contrato desde 2019 têm, num ano, contratos de 3 vezes ou mais o teto
do porte; Empresa B, Empresa D e Empresa G estão entre eles); (b) valor inicial do contrato no SIGA (soma de quantidade vezes valor unitário
original dos itens) contra o valor inicial no PNCP, para o mesmo processo e a mesma raiz (medido em 15/12/2026 com o valor total do
SIGA: 387 de 7.990 divergem mais de 1% e R$ 10 mil, a maioria por aditivo; por isso a comparação é com o valor original dos itens);
(c) valor do extrato no Diário contra o valor original no SIGA. O grau de (b) e (c) sai da raridade medida na primeira execução.
Calibragem de 15/12/2026: (b) e (c) eram quase todas unidade de período (valor mensal contra global): SIGA R$ 6.916,66 x PNCP
R$ 82.999,92 (12 vezes), R$ 1.592,26 x R$ 95.535,60 (60 vezes), R$ 43.702 x R$ 524.424 (12 vezes), ou PNCP R$ 0,00; antes da regra
havia 346 fornecedores com divergencia_siga_pncp e 179 com divergencia_diario_siga. Agora não diverge quando um dos valores é zero nem
quando a razão maior/menor está a menos de 2% de um inteiro entre 2 e 60; R$ 157.497.113,93 x R$ 99.671.672,10 continua divergindo.
Calibragem de 17/12/2026 (`regras-fp-22`): consórcio ligado à consorciada por sociedade não é rede (o par sai dos fatores de vínculo e de concorrente ligado; a ficha segue mostrando); a categoria de ramo evento não inclui eventos climáticos, desassoreamento e drenagem; `preco_acima_mediana` ignora item de quantidade 1 (lote); `divergencia_siga_pncp` só ocorre quando nenhum valor do SIGA (soma dos itens, total do contrato) nem o extrato do Diário bate com o PNCP, e o texto cita os dois valores do SIGA. Explicação legítima acrescentada ao roteiro: o SIGA registrar o valor estimado e o PNCP o contratado, com o desconto da disputa.

RF-MET-4 (P1) — ficha de caso na página da empresa, no início da etapa 07: grau, famílias, achados em quatro partes, data em que virou
padrão, documentos a pedir (união do "documento que decide" dos achados). A minuta de LAI que já existe (`Empresas::minutas`) passa a
listar esses documentos. Lista dos casos com grau padrão na página "Alertas de contratação", da mais recente para a mais antiga.

RF-MET-5 (P1) — histórico: execução diária grava, por fornecedor e achado, a primeira e a última vez em que apareceu, a família, o
grau e a versão das regras (hash do código de leitura e do catálogo); liga o fornecedor às apurações públicas já no banco (tomadas de
contas, sindicâncias, Parte IB) e aos casos de `docs/indicios/casos/`.
Padrão vigente x encerrado: o caso guarda também `padrao_ate` (vazio = vigente, 3 ou mais famílias valendo hoje; preenchido = encerrado, a última data em que valiam); as telas, a fila do TCE-RJ e o lote da IA tratam só o vigente como padrão, e o relatório semanal traz os encerrados na semana (migração 070).

RF-MET-6 (P1) — relatórios: semanal (padrões novos, padrões que ganharam família, achados novos dos padrões antigos) e mensal
(padrões que viraram apuração e antecedência em dias, apurações sem padrão anterior, padrões marcados como falso positivo, variação das
taxas de base). Ficam no painel, área restrita, um por período, com histórico e JSON. Execução que falha não apaga o relatório anterior
e aparece no seguinte.

RF-MET-7 (P2) — IA redatora e contraditora (seção 5 do método), em lote semanal, só para padrões novos ou alterados, com as travas
automáticas (citação por frase, números conferidos contra os achados, vocabulário proibido, descarte do resumo se sobrar menos da
metade), teto de chamadas por execução, chave em arquivo fora do git, pessoas físicas pseudonimizadas. Antes de ligar: validação nos
casos conhecidos (Empresa A, Empresa B, Empresa C, Empresa E) e em seis padrões sem apuração, com revisão humana registrada.
Validação feita em 15/12/2026 (docs/indicios/ia/validacao-2026-12-15.md): 10 casos, 0 descarte nas travas, revisão humana sem erro de
fato; ajuste: anotação só citada com a ressalva de que, sozinha, não é indício. Modelo claude-opus-5-5, esforço medium.
Implementado em 15/12/2026: `tools/leitura_ia.py`, tabela `ia_leitura` (migração 068), passo semanal no cron, resumo na ficha e amostra no relatório semanal.

RF-MET-8 (P3) — IA leitora e comparadora (seção 5 do método): só quando houver fonte em que a regra de texto se abstém em volume
que justifique; validação de 20 casos rotulados, 18 acertos no mínimo.

RF-MET-9 (P1) — achado `emergencia_repetida` (família modalidade, 17/12/2026): rodadas de contratação emergencial da mesma empresa na mesma unidade,
com rodada nova quando a data está a mais de 30 dias do início da rodada anterior, máximo numa janela de 24 meses e corte relativo à unidade (`max(3, p90 + 1)`
com 10 pares ou mais; 3 com menos), conforme a seção 3 do método. Fato, explicação legítima e documento que decide como nos demais achados de modalidade; um
achado por raiz, com "Mais N unidade(s)". Cálculo em função pura (`Leitura::emergenciaRepetida`), provada em `tests/provar_leitura.php`.

Aceite do conjunto: Empresa A vira padrão em 27/02/2026 (preço, modalidade, cadastro); Empresa B vira padrão (modalidade, cadastro,
preço ou contradição); o relatório mensal, rodado sobre o histórico reconstruído, mostra a antecedência dos casos conhecidos.

### Leitura por órgão (docs/indicios/metodo.md, seção 8) — especificada em 15/12/2026

Medida que a motivou: entre 85 unidades com R$ 10 milhões ou mais em contratos privados desde 2021, só a SERGB e o DRM ficam entre os
10% mais extremos em quatro sinais ao mesmo tempo (concentração, contratação direta, valor a fornecedores em padrão, categoria
atípica). Nenhum sinal de empresa mostra isso.

RF-ORG-1 (P1) — achados de órgão nas quatro famílias da seção 8 do método (concentração, modalidade, fornecedores, finalidade), na
janela de 24 meses móveis, com as quatro partes do RF-MET-1. Raridade entre as unidades do universo (R$ 10 milhões ou mais em
contratos com fornecedor privado na janela), mostrada como "N de M unidades (X%)". Fornecedor privado como na leitura por empresa.

RF-ORG-2 (P1) — grau do órgão: pista quando o sinal está entre os 10% de unidades mais altas (finalidade: a regra própria da seção
8); padrão com pistas de 3 ou mais famílias; data em que virou padrão, avaliando a janela no fim de cada trimestre desde 2021
(histórico reconstruído) e todo dia daí em diante.

RF-ORG-3 (P1) — roteiro de explicações legítimas e documentos por sinal de órgão: central de compras ou órgão-meio que compra para
outros; unidade pequena com um único serviço essencial; programa de governo com fornecedor definido em lei ou convênio; documentos:
plano anual de contratações, regimento e finalidade legal da unidade, ato de delegação da compra, processos SEI dos maiores contratos.

RF-ORG-4 (P1) — página do órgão no painel (`/painel/orgao`, que já existe): seção "Leitura do órgão" com grau, famílias, achados, os
fornecedores dele em padrão com link para a ficha de cada um, e documentos a pedir; minuta de LAI do órgão com esses documentos.
Página de alertas: lista "Órgãos com padrão".

RF-ORG-5 (P1) — histórico (`orgao_historico`, como o caso_historico) e relatórios: o semanal lista órgãos que viraram padrão ou
ganharam família; o mensal mede as apurações por órgão (tomadas de contas, sindicâncias e decisões do TCE com a unidade) contra a data
do padrão.

RF-ORG-6 (P2) — IA redatora e contraditora para órgão em padrão, com os prompts validados adaptados (o objeto é o órgão; os achados
incluem o resumo de cada fornecedor em padrão), validação em SERGB, DRM e duas unidades sem padrão antes de ligar no cron semanal.

Implementado em 16/12/2026 (RF-ORG-1 a RF-ORG-5; `app/Leitura.php`, migração 069, `/painel/orgao`, alertas e relatórios); RF-ORG-6 segue pendente. A unidade que não tem pasta de contratos avaliados abre em `/painel/orgao/<sigla em minúsculas>`.

Aceite: SERGB padrão com as quatro famílias; SEGOV e SETRAB sem padrão; a primeira execução registra o número de órgãos em padrão e os
cortes medidos; nenhuma unidade de ente público como fornecedor entra na conta (fornecedor privado).

### Leitura por evento (docs/indicios/leitura-por-evento.md) — especificada e implementada em 17/12/2026

Medida que a motivou (produção, 17/12/2026): 1.763 contratos do SIGA desde 2021 têm termo de evento no objeto, R$ 1,24 bilhão. Extrair o nome do
evento do texto não funciona sozinho (uma expressão regular achou nome em 302 dos 1.763; o agrupamento por par de palavras mistura nome de
evento com vocabulário de contrato). Por isso o evento é uma entrada de catálogo confirmada por pessoa. Terceiro recorte do método, depois da
empresa e do órgão: a leitura por empresa não vê que outra montadora vendeu o mesmo evento antes, e a por órgão não vê as outras unidades no
mesmo evento.

| Id | Requisito | Prioridade |
|---|---|---|
| RF-EVT-1 | Catálogo `app/dados/eventos.json` (JSON, não YAML: o servidor não tem leitor de YAML, e `docs/` não vai ao servidor) com id, nome, apelidos, organizador com fonte, quem confirmou e quando; validado na prova (`tests/provar_eventos.php`, no CI): ids únicos, apelido não vazio, apelido que não casa com o vocabulário genérico (`app/dados/eventos-vocabulario.txt`) | P1 |
| RF-EVT-2 | Casamento de contrato com evento pelo objeto normalizado (minúsculas, sem acento, "x + y" vira "xy", o que não é letra nem dígito vira espaço), com fronteira de palavra ("riw" não casa "triwall"); edição = ano da contratação; cancelados fora (`Empresas::sigaValido`); ente público e estatal mostrados, mas fora dos sinais (`Leitura::raizesPrivadas(true)`) | P1 |
| RF-EVT-3 | Os cinco sinais por edição (compra dispersa, modalidade, preço, fornecedores, exclusividade), cada um com fato, raridade, explicação legítima, documento que decide e família; corte dos 10% entre as edições do catálogo, que só vale com 30 edições ou mais (antes disso tudo é anotação, com a explicação); preço unitário só quando o objeto traz a quantidade (m², cotas, inscrições), sem deduzir área; padrão = pistas de 3 ou mais famílias na mesma edição; vigente = a edição mais recente, encerrado = edição anterior | P1 |
| RF-EVT-4 | Página do evento `/painel/evento/<id>` (grau, uma tabela por edição, achados nas quatro partes, documentos a pedir, minuta de LAI por unidade), lista "Eventos" nos alertas (vigentes e encerrados separados, vazios com o porquê), "Contratos em eventos do catálogo" na ficha da empresa e na página do órgão (só quando há), bloco "Eventos" no relatório semanal | P1 |
| RF-EVT-5 | Candidatos a evento no relatório semanal (par de palavras raro no SIGA, em contratos de evento ou patrocínio de 2 ou mais unidades em 18 meses, fora do vocabulário genérico em arquivo versionado), sem gravar nada no catálogo | P1 |
| RF-EVT-6 | Dossiês no painel (`/painel/dossies`, `/painel/dossies/<slug>`), lidos de um diretório do servidor fora do git (`dossies_dir` na config; padrão `$HOME/doerj-var/dossies`), com a data do dossiê e o aviso de que o texto foi escrito com IA a partir dos dados do Lupa e ainda não foi revisado por pessoa (corrigido em 17/12/2026: o aviso anterior dizia "revisado por pessoa", o que era falso); links do dossiê para empresa (`raiz NNNNNNNN`), órgão e evento | P1 |
| RF-EVT-7 | Histórico `evento_historico` (como `orgao_historico`), por evento e edição, com padrão desde e até; sem ele, o semanal lista os eventos em padrão no dia, sem dizer quando viraram | P2 |
| RF-EVT-8 | IA redatora e contraditora da seção 5 do método aplicadas ao evento, depois de validadas em amostra | P2 |

Implementado em 17/12/2026 (RF-EVT-1 a RF-EVT-6; `app/Eventos.php`, `app/Dossies.php`, `app/Views/painel/evento.php` e `dossies.php`, sem migração);
RF-EVT-7 e RF-EVT-8 seguem pendentes.

Aceite (provas em `tests/provar_eventos.php` e `tests/provar_painel_http.php`): evento com 8 unidades, inexigibilidade, preço por m² dobrado e troca
de fornecedor vira padrão; evento com 2 unidades em pregão não vira; o apelido de um evento não casa o objeto de outro nem "triwall"; contrato
cancelado não entra; com menos de 30 edições tudo fica anotação, com a explicação; slug de dossiê inválido dá 404 e diretório ausente não quebra.

### Emendas parlamentares da ALERJ na leitura por empresa (docs/superpowers/plans/2026-12-17-emendas-alerj.md) — especificada em 17/12/2026

Fonte: JSON aberto do portal de transparência da ALERJ, lançado em 17/12/2026. Só as modalidades 3 (Finalidade Definida) e 5 (OSC)
trazem o CNPJ do beneficiário: 307 raízes em 2025–2026, das quais 40 têm contrato no SIGA (medido em produção em 17/12/2026).
Leitura pura, como `Sancionados`: não cria fator, não muda peso, score nem padrão.

| Id | Requisito | Prioridade |
|---|---|---|
| RF-EMD-1 | Migração 075 `alerj_emenda`, uma linha por emenda com a execução somada (dotação, empenhado, liquidado, pago); CNPJ só com DV válido | P1 |
| RF-EMD-2 | Coletor `tools/doerj_alerj_emendas.py --carregar` (e `--arquivos PASTA`): 200 não é sucesso; ano aceito só com colunas esperadas, contagem igual à declarada em `anos.json` e execução cobrindo 95% das emendas; ano recusado mantém o anterior; troca por ano numa transação; `siga_extracao` 'ALERJ-EMENDAS' | P1 |
| RF-EMD-3 | Passo no `doerj_cron.py` depois da CGU; CNPJs das emendas no `doerj_vinculos.py --exportar` para a carga da Receita | P1 |
| RF-EMD-4 | `app/Emendas.php`: `porRaiz` e `lista` (só beneficiária privada: natureza 2xxx/3xxx, ou modalidade 5 sem cadastro da Receita, marcada), filtros todos, contrato, sanção, impedida | P1 |
| RF-EMD-5 | `/painel/emendas` (restrita, no menu depois de "Sanções") e bloco na etapa 03 da ficha da empresa, com o aviso: pago é da emenda e não prova repasse; "Impedida" é impedimento técnico; receber emenda não é indício | P1 |
| RF-EMD-6 | Provas: `tests/test_alerj_emendas.py` (fixtures fictícias), `tests/provar_emendas.php`, rotas em `provar_painel_http.php`; manual do painel | P1 |
| RF-EMD-7 | Sinais candidatos, medidos antes de virar regra: emenda e contrato no mesmo órgão e ano; sócio em comum com fornecedor; entidade recém-aberta; concentração de um autor | P2 |
| RF-EMD-8 | CADIM da ALERJ como fonte de sanções: passou a RF-CAD-1 a RF-CAD-6 (18/12/2026) | — |

Pendente de verificação: acesso da hospedagem a `cgpof.alerj.rj.gov.br` (se falhar, carga pela máquina local com `--arquivos`).

### CADIM da ALERJ como fonte de sanções (docs/superpowers/plans/2026-12-18-cadim-alerj.md) — especificado em 18/12/2026

Página HTML do portal da ALERJ. A paginação do site falha (200 com aviso de erro); o filtro por tipo traz tudo (48 registros). 26 dos 48
trazem CPF sob o rótulo "CNPJ": pessoa física nunca é gravada. 22 PJ, 21 raízes, 7 com contrato no SIGA (medido em produção).
Leitura pura: fora de fator, score, padrão e rede.

| Id | Requisito | Prioridade |
|---|---|---|
| RF-CAD-1 | Migração 077 `alerj_sancao`, só pessoa jurídica com DV válido | P1 |
| RF-CAD-2 | Coletor `tools/doerj_alerj_cadim.py --carregar [--arquivos PASTA]`, por tipo de sanção; recusa a carga inteira com aviso de erro, página fora do formato, total < 30 ou < 80% do anterior; CPF descartado sem gravar nem imprimir; `siga_extracao` 'ALERJ-CADIM' | P1 |
| RF-CAD-3 | Passo no cron depois das emendas | P1 |
| RF-CAD-4 | `Sancionados::cadim` e `cadimPorRaiz`; alcance pelo tipo (inidoneidade e proibição alcançam o Estado; suspensão só o órgão); `posterior`; `Emendas` filtro sanção inclui o CADIM | P1 |
| RF-CAD-5 | Seção "CADIM da ALERJ" em `/painel/sancionados` e bloco na etapa 03 da ficha, com o aviso; manual | P1 |
| RF-CAD-6 | Provas: `tests/test_alerj_cadim.py` (fixtures fictícias, CPF ausente da saída), prova PHP de `Sancionados`, rotas em `provar_painel_http.php` | P1 |
| RF-CAD-7 | CADIM nos fatores de sanção (especificado em 18/12/2026, seção RF-CAD-7 da especificação): inidoneidade e proibição vigentes → `sancao_vigente` e `sancionada_na_assinatura`; o resto → `sancao_anterior`; suspensão da ALERJ não impede (decisão do usuário); CADIM em `sancoesDe`, selo e `sucede_sancionada`. Medido: nenhum score muda hoje. **Implementado e publicado em 18/12/2026**; em produção, nenhum score mudou | P1 |

### Contratos da ALERJ na leitura por empresa (docs/superpowers/plans/2026-12-18-contratos-alerj.md) — especificado, implementado e publicado em 18/12/2026 (RF-ACT-1 a 6)

Página HTML do portal da ALERJ, paginada por GET. 56 contratos em vigor, 40 raízes, sem data de início nem de fim. Leitura pura: fora de
fator, score e padrão (a ALERJ é outro Poder).

| Id | Requisito | Prioridade |
|---|---|---|
| RF-ACT-1 | Migração 078 `alerj_contrato`, só CNPJ com DV válido, com `visto_primeiro` e `visto_ultimo` | P1 |
| RF-ACT-2 | Coletor `tools/doerj_alerj_contratos.py --carregar [--arquivos PASTA]`; recusa a carga inteira sem o total declarado, com soma diferente do total, cartão fora do formato, total < 20 ou < 80% do anterior; documento que não é CNPJ descartado sem gravar nem imprimir | P1 |
| RF-ACT-3 | Passo no cron depois do CADIM; CNPJs no `doerj_vinculos.py --exportar` | P1 |
| RF-ACT-4 | `AlerjContratos::lista` e `porRaiz` com o cruzamento (SIGA, sanções, vínculos, score em cache) e filtros todos, executivo, sancao, vinculo, fora | P1 |
| RF-ACT-5 | Página `/painel/alerj-contratos`, menu, bloco na etapa 03 da ficha, aviso; manual 33.1 e fluxo 25 | P1 |
| RF-ACT-6 | Provas: `tests/test_alerj_contratos.py` (fixtures fictícias), `tests/provar_alerj_contratos.php`, rotas e menu | P1 |
| RF-ACT-7 | Contratos encerrados e datas (LAI à ALERJ); licitações da ALERJ | P2 |

### Licitações da ALERJ: coletor de editais (docs/superpowers/plans/2026-12-18-licitacoes-alerj.md) — especificado, implementado e publicado em 18/12/2026 (RF-ALI-1 a 6)

Página HTML do SCL da ALERJ. A paginação do site falha (200 com erro); o filtro por modalidade traz as 20 primeiras de cada (107 de ~840).
Sem vencedor nem CNPJ: acompanhamento, fora de score, ficha e padrão. Decisão do usuário: coletor de editais, sem LAI.

| Id | Requisito | Prioridade |
|---|---|---|
| RF-ALI-1 | Migração 079 `alerj_licitacao`, com documentos em JSON e `visto_primeiro`/`visto_ultimo` | P1 |
| RF-ALI-2 | Coletor `tools/doerj_alerj_licitacoes.py --carregar/--ler [--arquivos PASTA]`, um pedido por modalidade; recusa a carga inteira com o erro do SCL, página fora do formato, letra trocada, total < 50 ou < 80% do anterior | P1 |
| RF-ALI-3 | Passo no cron depois dos contratos da ALERJ | P1 |
| RF-ALI-4 | `AlerjLicitacoes::lista` com filtros abertas, ativas, suspensas, todas; nome da modalidade marcado como inferido | P1 |
| RF-ALI-5 | Página `/painel/alerj-licitacoes`, menu, aviso; manual cap. 35 e fluxo 26 | P1 |
| RF-ALI-6 | Provas: `tests/test_alerj_licitacoes.py` (fixtures fictícias), `tests/provar_alerj_licitacoes.php`, rota e menu | P1 |

## Atualização semanal dos benefícios — 16/12/2026

RF-BEN-8 (P1, implementado). As duas fontes têm execução semanal e mantêm a base anterior se a coleta falha ou perde mais de 10% das chaves ativas. A SEFAZ depende de sessão Windows ativa para iniciar o navegador.

A rotina semanal da linha do tempo só substitui o histórico após baixar todos os lotes e tabelas auxiliares da competência. A confirmação local da carga só é gravada depois do retorno bem-sucedido do servidor.

## Conferência da Receita e atualização semanal — 22/12/2026

A atualização semanal deve iniciar com PHP de linha de comando mesmo em ambiente com PATH reduzido. A conferência da linha do tempo compara contagens e competência sem refazer a carga. Estado em 22/12/2026: dezembro em produção, correção semanal em validação.

Aceite em 22/12/2026: o ponto de entrada passou em MySQL descartável. A publicação da correção semanal depende de aprovação separada.

## Vídeo institucional na home do LupaLegal — 24/12/2026

A home pública de lupalegal.rio apresenta o vídeo aprovado (1 min 22 s, dados fictícios) com controles nativos, legendas em português, imagem de capa e link direto para o arquivo. Nada toca sozinho e o MP4 só é baixado quando a pessoa pede. O acesso ao painel continua restrito.

## Prova sintética da consistência SIGA (25/12/2026)

A promoção de contratos e itens deve ser indivisível nos dois sentidos; uma transação não confirmada não pode alterar a geração visível. Este PR contém somente fixtures de verificação, com dados fictícios e ambiente MySQL 8.4 descartável. Nenhuma regra de produção, pontuação ou coleta é alterada.

## Prova sintética de consumo normativo (25/12/2026)

Um eventual consumidor de leis deve preservar identidades, versões, fontes e ambiguidades. Ausência no catálogo não prova inexistência; declarações de relação, inclusive negação e veto, são candidatas à revisão humana, nunca vigência confirmada. Este PR é uma prova de fixtures, sem ingestão de catálogo real ou alteração de pontuação.

## Hierarquia editorial do painel e dossiês (26/12/2026)

Rótulos de campos e tabelas devem usar o mesmo laranja queimado em todo o painel, inclusive os cartões de tabelas dos dossiês no celular. Títulos, subtítulos, rótulos e valores precisam de escala e peso distintos. Preservar dados, links, status, gravidade, cores de orientação, semântica e impressão legível. Aceite: contraste AA, sem overflow em 390 px, paridade desktop/mobile, sem JS e impressão.

## Controles responsivos do painel (26/12/2026)

Os grupos de navegação por filtro devem ser legíveis e distintos em telas pequenas, sem contorno coletivo em pílula, com alvo de toque de pelo menos 44 px, estado selecionado evidente inclusive sem cor e acesso por teclado. Os botões de ação usam cantos consistentes e rótulos que quebram sem cortar. No ALERJ, abreviar Abertas apenas no botão, preservar nome acessível completo e todos os filtros/consultas. Nenhuma mudança nas regras, dados ou URLs.
