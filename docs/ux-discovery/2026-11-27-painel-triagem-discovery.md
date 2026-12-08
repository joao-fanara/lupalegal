# Descoberta de UX: o triador de denúncia diante do Painel de Indícios RJ (27/11/2026)

Pedido do usuário (27/11/2026): revisão de UX com foco em quem recebe a denúncia e faz a triagem (ouvidoria, Disque Rio Contra a
Corrupção, corregedoria, controle interno). Método: documentos do projeto ([painel-piloto.md](../painel-piloto.md),
[cge-E-ouvidoria.md](../../dados/cge/estudo/cge-E-ouvidoria.md), [triagem-bateria.md](../triagem-bateria.md)) e medição das telas
em produção, só leitura, com link temporário criado e revogado no servidor (o token não saiu de lá). **Sem usuário real:** tudo
que é sobre comportamento é hipótese até o piloto. Regra de trabalho: cada recomendação diz o que a medição mostrou e por que leva
àquele passo.

## 1. Problema

- **Problema:** decidir, a partir do texto de uma denúncia, se ela tem "elementos suficientes" para apuração; hoje a triagem é
  manual, sobre o texto da ligação.
- **Quem sente:** o triador. No DRCC, de 967 a 2.473 ligações por ano, só 3% a 10% têm elementos suficientes (CGE-RJ, 2019 a 2024).
- **Alternativa de hoje:** abrir à mão o SIGA, o Diário, o CEIS/CNEP e a Receita, um de cada vez.
- **Escopo:** melhoria de produto existente; o painel nasceu como fila de risco, e o público mudou.

## 2. Persona

**Triador (prioridade 1).** Servidor de ouvidoria, corregedoria ou controle interno. Recebe um texto curto, sem acento, com sigla
de órgão e nome incompleto (assim foram reescritas as 25 denúncias da bateria). Tem minutos por caso, não horas. Não domina o modelo
de pontos e não precisa dele: precisa de fatos com fonte. Saída do trabalho: uma de três decisões, **arquivar**, **pedir elementos
ao denunciante** ou **encaminhar à área de apuração**, e um registro que justifique a decisão.

## 3. Tarefas (jobs)

- **Funcional:** "Dada a empresa ou o processo citado, o que as bases públicas sabem sobre ela, em especial com o órgão citado?"
- **Emocional:** não arquivar o que importa e não encaminhar o que é ruído; não parecer que acusou alguém sem base.
- **Social:** a decisão precisa ser defensável diante da chefia e do denunciante (registro com fonte e data).

## 4. Jornada, com o atrito medido

Casos D05, D07, D08, D13, D20, D21 e D24 da bateria, medidos em produção em 27/11/2026 (depois de `a92a431` e `9b139fa`).

| # | Passo do triador | O que a tela oferece | Medido | Atrito |
|---|---|---|---|---|
| 1 | Abre o painel | Visão geral: números da fila, empresas em evidência, fatores, órgãos, mapa | 1.534 palavras; **nenhum campo de busca** nem de processo | A primeira tela responde a outra pergunta ("quem é mais arriscado"); o triador precisa saber que a entrada é a aba Empresas |
| 2 | Procura a empresa ou o processo | `/painel/empresas`: formulário da fila (nome/CNPJ, nível, órgão, fator) e, abaixo, o de processo | **7 campos antes do resultado**; busca 1,1 a 1,4 s (3,6 s a frio) | Três dos quatro filtros servem à fila, não à triagem; o campo de processo vem depois deles |
| 3 | Lê a resposta da busca | Fila, "no acervo, sem indício", "você quis dizer", "nenhum nome igual no acervo" | D05, D08, D13: gabarito em 1º; D24 (inventada): "nenhum nome igual"; D20 (multada, sem contrato): sugestões erradas | As mensagens distintas funcionam; a sanção fora do acervo é lacuna de dado (na fila da outra sessão) |
| 4 | Abre a ficha e procura o órgão citado | Ficha com 10 a 11 seções, na ordem Receita, Score, Grafo, Capacidade, Sócios, Linha do tempo, Vínculos, Sanções, Contratos (Diário), Contratos (SIGA) | **Primeira menção ao órgão citado na palavra 634 de 1.393 (D13), 865 de 1.159 (D07), 1.286 de 1.515 (D05) e 2.863 de 11.869 (D08)** | O fato que decide a triagem (há contrato com aquele órgão?) fica depois de grafo, linha do tempo e vínculos |
| 5 | Confere sanção e situação | Selo da razão social no topo (D08: "EM RECUPERACAO JUDICIAL"); seção Sanções na palavra 524 a 1.837 | Selo visível logo no topo; Sanções depois da linha do tempo (D08: 153 eventos) | A situação já sobe; a sanção não |
| 6 | Ficha grande | D08 (127 contratos no Diário, 40 no SIGA): **11.869 palavras, 181 KB**, contratos do SIGA a partir da palavra 11.044 | Sem paginação nem recolhimento | O triador rola dezenas de telas; "O que esta ficha não mostra" fica depois disso (há um link no topo) |
| 7 | Guarda e justifica | "Imprimir esta ficha" (palavra 16 a 48) | A impressão esconde só controles (nav, filtros, botões); imprime a ficha inteira | D08 vira um documento de dezenas de páginas; não há resumo de uma página nem "copiar resumo" para o ofício ou a planilha do piloto |
| 8 | Decide | Nada na tela | — | A decisão (arquivar, pedir elementos, encaminhar) e o motivo ficam fora do sistema; pelo piloto, numa planilha do dono (decisão 4) |

Processo (D21): 2 empresas e o link do SEI em 1,8 s, com 752 palavras. Funciona.

## 5. Mudanças priorizadas

Esforço: P (horas), M (um dia). Impacto na triagem: quanto encurta o caminho do relato à decisão, pelo que a medição mostrou.

| # | Mudança | Por que (medição) | Esforço | Impacto |
|---|---|---|---|---|
| 1 | **Busca na entrada:** um campo "Empresa, CNPJ ou nº do processo" no topo da Visão geral, que decide sozinho se é CNPJ, processo ou nome | Passo 1: a tela inicial não tem busca; o piloto já tirou o score do centro | P | Alto: vale para todo caso |
| 2 | **Empresas com a busca primeiro:** um campo só (nome, CNPJ ou processo); nível, órgão e fator dentro de "Filtrar a fila" recolhido | Passo 2: 7 campos antes do resultado, 3 deles inúteis para a triagem | P | Médio |
| 3 | **Bloco "Para a triagem" no topo da ficha:** situação na Receita e selo; sanção vigente (sim/não, com link); órgãos contratantes com sigla e número de contratos (a outra sessão já faz o resumo de órgãos: juntar); valor total no Estado; vínculos e fatores (contagem, com link); "o que esta ficha não mostra" em uma linha | Passos 4 e 5: o órgão citado aparece entre 45% e 85% da página, e a sanção depois da linha do tempo | M | Alto: responde as perguntas da triagem em uma tela |
| 4 | **Órgão citado levado da busca para a ficha:** `?orgao=SIGLA` destaca e põe primeiro os contratos daquele órgão | Passo 4: mesmo com o resumo, o contrato com o órgão está numa lista de até 167 itens | P (depois do 3) | Alto nos casos com muitos contratos |
| 5 | **Listas longas recolhidas:** 10 primeiros contratos do Diário e do SIGA, 10 eventos da linha do tempo, e "ver todos (N)" | Passo 6: 11.869 palavras e 181 KB numa ficha | P | Médio: tempo de leitura e de carga |
| 6 | **Resumo de triagem para imprimir ou copiar:** uma página com o bloco do item 3, sanções, contratos com o órgão citado, "o que não mostra", data da base e quem consultou; botão "Copiar resumo" (texto puro) para o ofício ou a planilha do piloto | Passo 7: a impressão leva a ficha inteira | M | Alto para a justificativa da decisão |
| 7 | Seções na ordem da triagem: Sanções e Contratos antes de Grafo, Linha do tempo e Doações | Passos 4 e 5 | P | Médio (o item 3 resolve a maior parte; fazer só se o piloto pedir) |
| 8 | Menu em pílula vira elipse no celular quando quebra em linhas | Visto na prévia a 375 px | P | Baixo |

**Não fazer agora:** tela de registro da decisão no painel. O piloto escolheu a planilha do dono (decisão 4) e só leva para a tela
se o piloto continuar; o item 6 ("copiar resumo") cobre a ponte até lá.

**Na fila da outra sessão (cobertura de dado, não interface):** sanção de empresa fora do acervo (D20, D26), sigla tratada como
conectivo (DAS), variações de nome do órgão (SECID/SEIOP, SETRAM/SETRANS), OSS e contratos de gestão (D19), sócio servidor sem CPF (D07).

## 6. O que NÃO mudar

- **O aviso de cautela** ("indícios para verificação, não prova") e o "não pontua no score" dos selos de contexto: protegem o triador de
  transformar indício em acusação, que é o risco emocional e social do trabalho.
- **As mensagens distintas da busca** ("nenhum nome igual no acervo", "no acervo, sem indício", "você quis dizer"): a bateria mostrou
  que separam ausência de dado de ausência de indício, e as duas são resposta de triagem (D24 dá "nenhum nome igual", correto).
- **Fatores com detalhe e fonte, e "Fundamento":** é o que torna a ficha citável num despacho.
- **"O que esta ficha não mostra"** com o parágrafo "Para a triagem": diz o que as bases não alcançam (SEI, SIAFE, outras licitantes).
- **Busca por processo** (D21: 2 empresas e o SEI em 1,8 s).
- **Dado pessoal só no painel, termos de busca fora do log, sem JavaScript obrigatório, CSP sem inline, os dois temas.**
- **Grafo, linha do tempo e doações:** ficam, abaixo do bloco de triagem. São o diferencial do painel (piloto, seção 1) e servem ao
  passo de encaminhar, não ao de triar.

## 7. Como medir (liga ao piloto)

- Bateria: para cada caso, **palavras até a primeira menção ao órgão citado** (hoje 634 a 2.863) e **palavras até "sanção: sim/não"**;
  meta depois do item 3: as duas abaixo de 150 palavras.
- Tamanho da ficha maior (D08): de 11.869 palavras e 181 KB para menos de 2.000 palavras na primeira carga (item 5).
- Impressão do resumo (item 6): uma página A4 nos casos da bateria.
- No piloto: M3 (minutos por caso contra a linha de base) e M2-A (decisão mudada), já definidos em `painel-piloto.md`.

## 8. Premissas e riscos

- Premissa não validada: o triador lê de cima para baixo e decide pelo órgão, pela sanção e pelo valor. Confirmar nas primeiras
  sessões do piloto (observar onde ele procura antes de mexer em mais coisas).
- Risco: o bloco de triagem virar um "veredito" lido como acusação. Mitigação: só fatos com fonte, sem nota nem cor de risco no bloco.
- Risco: duas sessões mexendo na ficha ao mesmo tempo (o resumo de órgãos da outra sessão e o bloco do item 3). Fazer em sequência,
  com uma só dona do arquivo `empresa.php` por vez.
