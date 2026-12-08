# Piloto de 90 dias do Painel de Indícios RJ: plano (27/11/2026)

Pedido do usuário (27/11/2026), depois da análise isenta do painel feita na mesma data: decidir com dados se o painel vira
ferramenta de um órgão, segue como está ou é arquivado. **Revisado no mesmo dia:** o usuário escolheu dois públicos (triagem
de denúncia e verificação antes de assinar). **Este documento só planeja: nada foi feito.** As decisões que cabem ao
usuário estão no fim.

## Por que um piloto, e não um produto

Medido em 27/11/2026, no código, nos documentos do projeto e no banco de produção (só contagens):

| Fato | Número | Fonte |
|---|---|---|
| Idade da parte de empresas, score e painel | 4 dias (24 a 27/11/2026), 59 commits em `app/Empresas.php` e `public/painel` | `git log` |
| Erros de regra corrigidos | 19 em 3 dias; risco alto passou por 14, 50, 24, 46, 50, 39, 44 e 47 empresas | [falsos-positivos.md](falsos-positivos.md), STEPS.md |
| Calibração dos pesos | nenhuma com caso apurado (item A5, aberto) | [falsos-positivos.md](falsos-positivos.md) |
| Teste contra os casos da CGE-RJ | risco médio ou alto em 6,4% dos contratos apontados contra 4,3% nos demais | [indicios/cge-rj.md](indicios/cge-rj.md), seção 3 |
| Links de acesso criados | 16, dos quais 12 de teste ou conferência; 4 para "SECTI" e "equipe", criados entre 26/11 22h e 27/11 11h | `painel_acesso` |
| Uso dos 4 links reais | 60 páginas vistas, cada link num dia só | `painel_acesso_log` |
| Casos revisados (falso positivo ou dúvida) | 0 | `risco_revisao` |

**O que já existe nos órgãos de controle e cobre o Estado do RJ** (pesquisa de 27/11/2026, fontes no fim):

- **TCE-RJ:** robô Alice desde 2021, sobre os editais do SIGFIS; aponta empresa impedida e empresas com sócios em comum.
- **MPRJ:** Painel de Compras (GADG com o GATE): compras do Executivo estadual com alertas de sobrepreço. Pelo convênio de
  dezembro de 2020, a CGE-RJ e a PGE-RJ também o usam.
- **CGE-RJ:** PSCI (alertas de sobrepreço; escolheu as 13 auditorias de 2026 que acharam os casos de maior substância) e
  trilhas de auditoria desde 2019 (CEIS contra empenhos, fracionamento).
- Esses órgãos têm CPF completo, pagamentos (SIAFE-Rio), os autos do SEI e dado sigiloso. O painel não tem nenhum deles.

**O que não foi encontrado em lugar nenhum:** ferramenta que leia o DOERJ para extrair contratos, nem a combinação de
vínculos societários entre fornecedores do mesmo órgão, linha do tempo de sócios e cruzamento com as nomeações publicadas
no Diário. É o que o painel tem de próprio. Ausência de evidência, não prova: as ferramentas de inteligência do MPRJ são
sigilosas.

**Leitura:** o painel acrescenta no eixo societário e no Diário como fonte; é inferior no eixo de preço (de onde vêm os
casos de maior substância da CGE) e repete o que existe no eixo de sanção. Ninguém o usa ainda, e o score não está
validado. Vender agora não tem base; deixar "interno" sem dono também não. O piloto existe para medir o que falta.

## Os dois públicos (decisão do usuário, 27/11/2026)

O score sai do centro. Nos dois casos a porta de entrada é uma empresa, um CNPJ ou um processo, e não a fila de risco.

| | A. Triagem de denúncia | B. Verificação antes de assinar |
|---|---|---|
| Quem | ouvidoria, corregedoria, controle interno setorial | agente de contratação, pregoeiro, equipe de planejamento da contratação |
| Pergunta | "Chegou denúncia contra a empresa X ou o processo Y; o que existe sobre ela?" | "Posso seguir com este fornecedor, ou há algo a diligenciar?" |
| O que precisa receber | tudo o que o acervo sabe, numa página, em minutos, e o que o painel **não** vê dito com clareza | resposta de verificação item a item, com fonte, data da base e dispositivo legal; **nunca** um rótulo de "risco alto" |
| Por que importa | na CGE-RJ, só 3% a 10% das ligações anticorrupção chegam com elementos para apuração ([indicios/cge-rj.md](indicios/cge-rj.md), seção 2): a triagem é o gargalo | preventivo: o problema é achado antes do contrato, e não na auditoria |
| Pergunta do piloto | o painel encurta a triagem e muda a decisão (arquivar, pedir elementos, encaminhar) em algum caso? | a verificação acha, antes da assinatura, algo que a consulta obrigatória ao CEIS e ao CNEP (Lei 14.133, art. 91, § 4º) não mostraria sozinha? |

Cuidado próprio do público B: o pregoeiro não pode inabilitar licitante por um indicador do portal. A saída aponta o que
diligenciar; não substitui as certidões que o processo exige nem é motivo de inabilitação, e a página diz isso.

## O que cada público já tem e o que falta (conferido no código em 27/11/2026)

### A. Triagem de denúncia

**Já tem:** a ficha `/painel/empresa/{CNPJ ou raiz}` (sócios com CPF mascarado, vínculos, sanções, contratos com processo
SEI, linha do tempo societária, grafo, fatores com fundamento, capacidade econômica, botão de imprimir), a consulta à IA e a
marca "em dúvida".

| # | Lacuna | Efeito na triagem | Tamanho |
|---|---|---|---|
| A1 | A busca do painel procura só na fila de risco, e a fila descarta a empresa sem fator (`Empresas::riscos`: `if (!$e['fatores'] && !$e['descartados']) { continue; }`) | "Nenhuma empresa com estes filtros" não distingue "fora do acervo" de "no acervo, sem indício", e a segunda também é resposta de triagem | pequeno: buscar no acervo todo e dizer qual dos dois casos |
| A2 | Sem busca por processo no painel; existe só na página pública `/empresas?processo=` | denúncia costuma citar o processo SEI | pequeno: reaproveitar a consulta pública |
| A3 | A busca pelo nome de pessoa (sócio ou servidor citado na denúncia) está só em `/interno/?p=servidores`, que pede a senha do cPanel | o triador do órgão não tem essa senha | médio; dado pessoal: decisão 9 |
| A4 | A ficha não diz o que o painel não vê nem sugere o passo seguinte (autos do SEI, pagamento no SIAFE-Rio, pedido de elementos ao denunciante) | "nada encontrado" pode ser lido como "nada existe" | pequeno: um bloco fixo de texto |

**A1, A2 e A4 no ar em 27/11/2026** (commit `4035190`; publicação e conferência no ar registradas no STEPS.md):
- **A1:** a busca por nome (3 letras ou mais) ou CNPJ (8 dígitos ou mais) mostra, abaixo da fila, a seção "No acervo, sem indício na
  fila" (Diário e SIGA, ente público marcado), e a mensagem certa para cada caso: fora do acervo, fora só pelo filtro ou termo curto
  demais. A ficha `/painel/empresa/{raiz}` abre empresa só no SIGA e sem fator (antes dava 404), e o 404 diz a cobertura do acervo.
- **A2:** formulário "Processo (SEI ou outro)" em `/painel/empresas`, com as empresas do Diário e os fornecedores do SIGA, o nível de
  cada um na fila e o link para o SEI. O número do processo, como a busca, não vai para o log de acesso.
- **A4:** seção "O que esta ficha não mostra", com o parágrafo "Para a triagem", e link para ela no topo da ficha.
- Arquivos: `app/Views/painel/_pecas.php`, `empresas.php`, `empresa.php`, `public/painel/index.php`, `tests/provar_painel_http.php`.
  Implementação pelo `programador`; a revisão achou e corrigiu um erro de mensagem (empresa da fila escondida só pelo filtro de nível
  aparecia como "fora do acervo") e acrescentou a prova.
- Provas: `provar_contratacoes.php` 304 ok, `provar_painel_http.php` 134 ok, 0 falhas. Visto no navegador local, em desktop e 375 px,
  sem rolagem lateral e sem `style=""`.
- **Tempo medido em produção (só leitura):** nome específico 0,1 a 0,2 s; CNPJ 0,2 s; termo genérico ("serviços") cerca de 4 s,
  somando Diário (2,4 s) e SIGA (2,0 s), porque `LIKE '%termo%'` varre as tabelas. Aceito para o piloto; se incomodar, exigir mais
  letras ou um índice de texto.

### B. Verificação antes de assinar

**Já tem:** sanções completas do CEIS, do CNEP e do SIGA no banco, para qualquer CNPJ; os fatores sucessora de sancionada,
sócio administrador sancionado, condenada pela Lei 12.846 e recém-aberta; capacidade econômica (porte e capital contra o valor
contratado, fora do score).

| # | Lacuna | Efeito | Tamanho |
|---|---|---|---|
| B1 | CNPJ que nunca contratou com o Estado dá 404 ("Esta empresa não aparece nos contratos e licitações do acervo"). É justamente o licitante novo, e a recém-aberta, o caso que mais interessa | bloqueia o uso | a sanção já pode ser respondida com o banco; abertura, situação, porte e sócios não: a base da Receita no servidor só tem as contratadas (cerca de 15,5 mil), e a base inteira ficou na máquina local (DP-21). Decisão 7 |
| B2 | Não há como comparar os participantes de um certame entre si | é a lacuna mais séria do score (nenhuma fonte pública traz as propostas perdedoras), e o pregoeiro tem a lista em mãos | médio: entrada de 2 a 20 CNPJs, vínculos calculados na hora (sócio, endereço, telefone, e-mail) e contra as sancionadas; depende de B1 |
| B3 | A saída é a ficha com score, e não uma verificação | o pregoeiro precisa de "o que diligenciar", com base legal | médio: página de verificação (itens abaixo) |
| B4 | Acesso por link de 48 h para "servidores de muita confiança" | não serve a equipes de contratação, que são muitas e trocam de pessoas | decisão 8 |

**Itens da verificação (B3).** Cada item sai como "sem achado", "atenção" ou "não verificável", com a fonte, a data da base
(edição da Receita, dia do CEIS, do CNEP e do SIGA) e o dispositivo:

1. Sanção que alcança o Estado do RJ na data (CEIS, CNEP, SIGA; Lei 14.133, art. 156, §§ 4º e 5º).
2. Condenação pela Lei 12.846 (CNEP).
3. Sucessora ou ligada a sancionada: mesmos donos, mesmo endereço, sucessão (art. 160: a sanção se estende à sucessora e à
   coligada do mesmo ramo).
4. Sócio com poder de administração sancionado (art. 160).
5. Situação cadastral na Receita e abertura nos 12 meses anteriores.
6. Porte declarado contra o valor estimado (LC 123, art. 3º): o teto é de receita bruta anual, não de valor de contrato; dá
   "atenção", nunca impedimento.
7. Entre os participantes (B2): sócio, endereço, telefone ou e-mail em comum.
8. Só se o usuário decidir (decisão 9; dado pessoal): sócio com nome igual ao de servidor do órgão contratante (art. 9º,
   § 1º, e art. 14, IV). Nome igual, nunca "é o servidor".

**Ordem:** o público A começa com o que já existe mais A1, A2 e A4 (pequenos). O público B só começa depois de B1, B3 e B4;
B2 vem logo depois de B1.

## Escopo durante o piloto

| Continua | Fica congelado |
|---|---|
| Carga diária, segurança, correção de erro de regra e de falso positivo (com registro em [falsos-positivos.md](falsos-positivos.md)) | Fatores novos, camadas novas do mapa, aba Órgãos, doações eleitorais, redesign |
| As lacunas A1 a A4 e B1 a B4 desta página, e o que um participante pedir para os dois usos | Qualquer mudança de peso fora de correção registrada |

Toda correção de regra durante o piloto entra numa nota datada nesta página, para separar o efeito da regra do efeito do uso.

## Pré-requisitos (antes do dia 1)

1. **Dono institucional definido** (decisão 1): a unidade que usa, responde pelo uso e assina como controladora do
   tratamento de dado pessoal.
2. **Fase 2 de [painel-separacao.md](painel-separacao.md) feita:** dado pessoal num banco que o usuário do site público não
   lê, com a prova de "acesso negado". Sem isso o painel não é mostrado a ninguém de fora da equipe atual.
3. **Formalização mínima com o dono:** documento do próprio órgão (ofício, despacho ou termo) dizendo que o painel é
   ferramenta de apoio, para quais finalidades (triagem e verificação), quem são os participantes e que o resultado é indício
   para verificação. É o que dá base ao tratamento de dado pessoal (LGPD, arts. 7º, III, e 23) e tira a operação da pessoa física.
4. **Consulta sobre o vínculo funcional do autor** (decisão 5), antes de qualquer conversa comercial ou de levar o painel a
   outro órgão: participação de agente público na contratação (Lei 14.133, art. 9º, § 1º) e titularidade de software feito
   no vínculo ou com recurso do órgão (Lei 9.609, art. 4º). Não bloqueia o piloto interno; bloqueia o passo seguinte.
5. **Validade dos links** (decisão 3, **tomada e no ar em 27/11/2026**, commit `4035190`): `PainelAcesso::HORAS` passou a aceitar
   720 h (30 dias), além de 24, 48 e 72 h; a área interna (`/interno/?p=links`) oferece "30 dias" e o padrão continua 48 horas.
   O link já era reutilizável até vencer (`entrar` não o consome), então o participante volta sozinho; revogar continua valendo
   no pedido seguinte. Com 48 h, a métrica M1 mediria o vencimento do link, não o interesse. Prova: `provar_painel_http.php`
   (720 h gravadas, valor fora da lista vira 48, entra duas vezes e cai depois de revogado).
6. **Participantes** (decisão 2): de 2 a 4 triadores (público A) e de 2 a 4 pessoas de contratação (público B), que façam
   esse trabalho de verdade, com a função anotada. De preferência do mesmo órgão, para o dono ser um só.
7. **Registro dos casos** (decisão 4): uma linha por caso, sem nome de pessoa física.
   - Comum: data; público (A ou B); chave (CNPJ, processo ou lista de CNPJs); minutos gastos; usou o painel (sim ou não).
   - A: decisão de triagem (arquivar, pedir elementos, encaminhar); "a ficha mudou a decisão?" (sim ou não).
   - B: quantos CNPJs; itens com "atenção" (números de 1 a 8); resultado da diligência (confirmou, afastou, não feita).
   - Comum: "o painel trouxe fato que você não acharia?" (sim ou não, e qual, numa frase sem nome de pessoa).
   Começa numa planilha do dono; só vira tela no painel se o piloto continuar.
8. **Linha de base:** de 3 a 5 casos de cada público feitos pelo caminho de hoje, sem o painel, registrados do mesmo jeito.

## Métricas e limiares

| # | O que mede | Como | Sucesso | Parada |
|---|---|---|---|---|
| M1 | Uso espontâneo (A e B) | participantes com acesso nas semanas 2, 4, 8 e 12 sem lembrete do autor (`painel_acesso_log`) | metade ou mais ativos na semana 8 | ninguém ativo na semana 8 sem lembrete |
| M2-A | Decisão de triagem mudada | casos com "a ficha mudou a decisão" no registro, conferidos pelo dono | pelo menos 1 em cada 5 casos | nenhum em 90 dias |
| M2-B | Atenção útil antes de assinar | verificações com "atenção" nos itens 3 a 7 (os que o CEIS e o CNEP sozinhos não mostram) e o resultado da diligência | pelo menos 1 atenção confirmada pela diligência | mais da metade das atenções afastadas pela diligência |
| M3 | Tempo (A e B) | mediana dos minutos com o painel contra a linha de base | metade do tempo ou menos (A); até 10 minutos por certame (B) | sem diferença (A); mais lento que a consulta de hoje (B) |
| M4 | Achado novo (A e B) | casos com "sim" na última pergunta do registro, conferidos pelo dono | pelo menos 1 | nenhum em 90 dias |
| M5 | Custo de manter | horas por semana do autor, falhas da carga diária, incidentes | registrado, sem limiar | — |

O acerto da fila de risco (revisar as 50 primeiras empresas) saiu das métricas: com os dois públicos, a fila não é a porta de
entrada. Pode ser medido à parte, se o dono quiser. Os limiares são escolha deste plano, não da literatura: servem para a
decisão não ser tomada pelo entusiasmo. Mudá-los depois de ver os números exige nota datada aqui.

## Cronograma

| Quando | O quê |
|---|---|
| Semana 0 | Pré-requisitos 1 a 8; A1, A2 e A4 |
| Semanas 1 e 2 | Público A: linha de base e apresentação de 30 minutos por participante, a partir de `/painel/como-funciona`. Construção de B1, B3 e B4 |
| Semana 4 | Ponto de controle 1: M1 e primeiros casos de A. Público B começa (linha de base e apresentação) |
| Semana 6 | B2 (comparação entre participantes) |
| Semana 8 | Ponto de controle 2: M1, M2-A, M3 de A; primeiros casos de B |
| Semanas 12 e 13 | Consolidação e decisão, registradas nesta página e no STEPS.md. O público B terá cerca de 8 semanas de uso, não 12: a decisão sobre ele pode pedir mais 30 dias |

## Decisão no fim

Vale para cada público separadamente: um pode continuar e o outro parar.

| Resultado | Caminho |
|---|---|
| M1 e M2 do público no sucesso, e M4 com pelo menos 1 | **Continuar e ampliar:** fase 1 da separação (endereço próprio), registro dos casos no painel e proposta à CGE-RJ por acordo de cooperação técnica (cessão do código AGPL e da operação, não venda de licença), depois da consulta do pré-requisito 4 |
| Só M1 ou só M2 no sucesso | **Ajustar e repetir por 60 dias**, mudando só o que os números apontarem |
| M1 ou M2 na parada | **Parar aquele uso.** Se os dois pararem: revogar os links, tirar `/painel/` do ar, manter a carga e a página pública `/empresas` (que vale como transparência sozinha) e guardar o catálogo de tipologias e o registro de falsos positivos |

## Decisões do usuário

1. **Dono institucional:** (a) corregedoria ou controle interno da SECTI (recomendado para começar: está ao alcance, recebe
   denúncias e tem contratações próprias para o público B); (b) CGE-RJ, por acordo de cooperação técnica; (c) (a) agora e
   (b) com os resultados.
2. **Participantes:** quem, de 2 a 4 por público, e com qual função.
3. ~~**Validade dos links do piloto:** 30 dias (recomendado) ou manter 24 a 72 h.~~ **Decidido em 27/11/2026: 30 dias, revogáveis** (feito, ver pré-requisito 5).
4. **Registro dos casos:** planilha do dono (recomendado) ou tela no painel desde o início.
5. **Consulta sobre o vínculo funcional e a titularidade:** a quem fazer (comissão de ética, PGE ou jurídico do órgão) e quando.
6. **Data de início** (o dia 1 só depois dos pré-requisitos 1, 2, 3, 5, 6 e 7).
7. **B1, CNPJ fora do acervo:** (a) só a sanção e o resto como "não verificável" (sem custo; recomendado para começar);
   (b) tabela reduzida da Receita no servidor (empresas ativas do RJ e vizinhos; tamanho a medir antes, a hospedagem é
   compartilhada); (c) consulta na hora a um serviço público de CNPJ (manda o CNPJ, dado de empresa, a terceiro; limite de
   consultas, licença e disponibilidade a conferir). Abertura, situação, porte e sócios do licitante novo só existem com (b) ou (c).
8. **B4, acesso das equipes de contratação:** link pessoal de 30 dias como os demais, ou uma página só de verificação, sem
   sócio nominal, com outro tipo de acesso.
9. **Dado pessoal nos dois usos:** a busca por nome de pessoa no painel (A3) e o item 8 da verificação (nome igual ao de
   servidor) entram ou ficam só em `/interno`.

## Fontes da pesquisa de 27/11/2026

- TCE-RJ, Alice nos editais: https://www.tcerj.tc.br/portalnovo/noticia/tce_rj_usa_inteligencia_artificial_para_encontrar_irregularidades_em_editais_de_licitacao
- MPRJ, Painel de Compras apresentado à CGE (2022): https://www.mprj.mp.br/web/guest/visualizar?noticiaId=111930
- MPRJ, classificação dos alertas: https://www.mprj.mp.br/web/guest/visualizar?noticiaId=120615
- CGU, Alice para o gestor: https://www.gov.br/cgu/pt-br/assuntos/auditoria-e-fiscalizacao/alice/alice-para-o-gestor
- CGU, Rede ODP estadual (RJ não está entre os pilotos): https://www.gov.br/cgu/pt-br/assuntos/informacoes-estrategicas/observatorio-da-despesa-publica/rede-odp/arquivo/carta-consulta-odp-estadual.pdf
- Lei 14.133 (arts. 9º, 14, 91, 156 e 160): https://www.planalto.gov.br/CCIVIL_03/_Ato2019-2022/2021/Lei/L14133.htm
- Lei 9.609, art. 4º: https://planalto.gov.br/ccivil_03/leis/L9609.htm
- PSCI, trilhas, orçamento e números da ouvidoria da CGE-RJ: documentos do SISGED lidos em [indicios/cge-rj.md](indicios/cge-rj.md).

**Não verificado:** o conteúdo do "Alerta Preventivo do SIGA" (IN CGE 57/2026, citada em `cge-rj.md`) e as ferramentas de
inteligência do MPRJ (sigilosas). Os textos dos arts. 14, 91, 156 e 160 da Lei 14.133 foram citados pelo código e pelos
registros do projeto e devem ser relidos no Planalto antes de entrarem na página de verificação.
