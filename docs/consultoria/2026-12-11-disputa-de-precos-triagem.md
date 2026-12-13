# Triagem da resposta do DeepSeek: disputa de preços (11/12/2026)

Fonte: `2026-12-11-disputa-de-precos-resposta-deepseek.md`. A resposta é opinião externa. Nenhuma regra nem peso muda sem decisão do usuário.

## Duas checagens feitas hoje

- **L1, preço do líder visível.** Conferido numa página real do SIGA, de um pregão de 27/11/2026:
  - o prazo das propostas acabava às 8h59 e a sessão abria às 9h;
  - na etapa de lances, cada lance aparece no histórico de mensagens com o valor, durante a disputa.
  **Conclusão:** a regra R3 usa só propostas, entregues antes de qualquer valor aparecer, então empatar não pode ser cópia do líder. O risco existe para medidas futuras sobre a etapa de lances. Isso foi verificado numa licitação só; falta conferir se vale para pregões de anos anteriores.
- **L7, horário dos lances.** O mesmo histórico de mensagens traz **data e hora (com segundos) de cada lance**, mas sem o nome de quem deu o lance. A tabela de lances da página traz o nome e o valor. É provável que dê para casar as duas pelo valor e pelo item. **[não verificado em escala]**
  O coletor atual não guarda o histórico de mensagens. Para ter os horários, é preciso coletar tudo de novo: cerca de 27 horas, em partes, como desta vez.

## Triagem

Procede: sim, em parte ou não. Custo: baixo (até 1 dia), médio (alguns dias), alto (semanas).

| # | Ponto do consultor | Procede? | Ação proposta | Custo |
|---|---|---|---|---|
| 1 | "O efeito some" é forte demais: o IC de R1 (0,78–2,18) ainda é compatível com 1,4–1,6 | **Sim** | Reescrever a leitura no documento 18 e o motivo de R7: "evidência insuficiente para pontuar; o teste só descarta efeito acima de ~2". Calcular o efeito mínimo detectável (L6) | Baixo |
| 2 | O controle por faixas é degenerado no topo (96–99% com o sinal) | **Sim** | Substituir as faixas por um modelo com o número de lotes como variável contínua (logaritmo), mantendo as faixas como conferência | Médio |
| 3 | Trocar "tem o sinal" por taxa e concentração por parceiro; medir o excesso do par sobre o esperado; comparar a empresa com e sem o parceiro no lote | **Sim**, é o centro da crítica | Medição nova por par: (a) excesso observado sobre o esperado; (b) a taxa de empate da empresa sobe só quando o parceiro está no lote? É o item 3 do Q1, o mais limpo segundo o consultor | Médio-alto |
| 4 | O SIGA mostra o preço do líder? (L1) | **Em parte** | Verificado: não afeta R3, que usa propostas entregues antes da sessão. Registrar a ressalva para qualquer medida sobre lances | Feito |
| 5 | Contador e coworking inflam os pares ligados do piloto 5.1 | **Em parte** | Os 20 pares "fortes" do piloto foram revisados à mão, e o fator de contato no painel já pesa pouco (10) e não conta para empresa grande. Mas o dossiê não disse isso. Ação: medir quantas empresas dividem cada endereço e telefone e excluir os compartilhados por mais de N (limiar a decidir) | Baixo |
| 6 | O rótulo mede detecção, que cresce com o tamanho | **Sim** | Já é parte do motivo do controle por volume. O remédio estrutural é o desfecho contínuo (ponto 20) | — |
| 7 | "Impressão digital" dos centavos | **Sim**, barato e novo | Medição por par: duas empresas repetem a mesma terminação de centavos incomum em vários lotes, com controle pelo que é comum no item | Baixo-médio |
| 8 | Faltam testes de falsificação (placebo, desfecho negativo, curva de especificações) | **Sim** | Acrescentar ao teste retroativo: (a) placebo com o sinal calculado só depois do corte; (b) desfecho negativo; (c) todas as combinações de limiar publicadas juntas | Médio |
| 9 | R1: o mínimo de 3 participantes exclui mercados concentrados; e o lote que fica com 2 após desclassificação? | **Em parte** | Hoje conta quem apresentou proposta, desclassificado ou não **[verificar]**. Registrar o viés (perde conluio, não inventa) | Baixo |
| 10 | R2: dicionário temporal nome→CNPJ e casamento probabilístico | **Em parte** | As edições guardadas da Receita começam em 2023, o que ajuda pouco em 2012–2022. Casamento probabilístico só para pesquisa, nunca para o painel. Primeiro medir quantos participantes ficam sem empresa, por porte | Médio |
| 11 | R3: separar empate no menor preço de empate no meio da tabela | **Sim** | Variante "empate na 1ª ou 2ª posição" | Baixo |
| 12 | R3: os 2% não valem igual para lote de R$ 1 mil e de R$ 1 milhão | **Sim** | Testar a distância em posições e em múltiplos do passo de preço do item, dentro da grade do ponto 8 | Baixo |
| 13 | R3: número de preços distintos no lote como ajuste | **Sim** | Variável de ajuste no modelo do ponto 2 | Baixo |
| 14 | R5: viés de sobrevivência ao excluir punidos antes do corte | **Em parte** | O universo exclui só quem tem sanção **vigente** no corte, não quem já foi punido alguma vez. O dossiê não deixou isso claro. Corrigir o dossiê; rodar também sem a exclusão, como conferência | Baixo |
| 15 | R5: o universo são contratados, mas o sinal vem de quem disputa (quem só perde fica de fora) | **Sim** | Variante com universo de todos os proponentes. Atenção: quem nunca contratou quase não recebe sanção de execução, e isso afeta o rótulo | Médio |
| 16 | R5: o intervalo entre a conduta e a punição pode ser longo para a janela de 24 meses | **Sim** | Medir esse intervalo nas sanções que trazem data do processo; testar uma janela de 36 meses | Baixo |
| 17 | R6: sinal de disputa contra rótulo de execução; nunca somar R1 e R5 | **Em parte** | Os rótulos já são separados e não se somam. Mas a crítica de fundo vale: dar peso maior ao R5 e a rótulos de conluio (ponto 21) | — |
| 18 | L8: várias propostas da mesma empresa no lote como sinal próprio | **Sim** | Medir com que frequência acontece e se agrupa por par | Baixo |
| 19 | L9: células pequenas na publicação agregada | **Em parte** | Não publicamos identificador, mas os números saem no painel de auditoria. Ação: mínimo de célula (por exemplo, 5) nas tabelas que podem sair do painel restrito | Baixo |
| 20 | Q5: desfecho contínuo (aditivos, sobrepreço por item, concentração de vitórias) em vez de punição | **Sim**, maior ganho de potência | Ver o que o arquivo de contratos do SIGA traz de valor inicial, aditivos e item **[verificar]**. Começar pela concentração de vitórias por órgão, que já sai dos dados atuais | Alto |
| 21 | Q5: rótulos de cartel (CADE, TCE-RJ, MP-RJ, outros entes) | **Sim**, a verificar | Levantar disponibilidade e formato de cada fonte antes de prometer; casamento só por CNPJ | Médio |
| 22 | Q2: supressão de lance como taxa por empresa, com setor | **Sim** | Medir junto com o ponto 3 | Médio |
| 23 | Q2: rodízio de vencedores, cobertura (perdedores logo acima do vencedor), posição fixa | **Sim** | Depois dos pontos 3 e 7, com a categoria do item | Médio |
| 24 | Q3: estatística por par em dois estágios, com inferência por permutação | **Sim** | Faz parte do ponto 3; a permutação substitui o intervalo atual quando há poucos casos | Médio |
| 25 | Q4: explosão transitiva no grupo de sócios | **Em parte** | O fator atual liga só por sócio direto, sem fechar a cadeia. Manter assim; se vier o grupo por sócios, exigir 2 sócios em comum ou ponderar | — |
| 26 | Q4: medir colisão de nome + CPF mascarado | **Em parte** | O usuário avalia o falso positivo como praticamente nulo. Medir custa pouco: quantos pares nome + CPF aparecem em municípios ou idades incompatíveis | Baixo |
| 27 | Q4: empresa fênix é regra registral, não risco estatístico | **Sim**, e já existe | O painel tem `sucede_sancionada` (30 pontos), com base legal no art. 160 da Lei 14.133 e no art. 14 da Lei 12.846. Proposta: usar a definição datada do `--socios` (sem vazamento) para alimentar esse fator | Médio |
| 28 | Q6: grade de limiares fixada antes de rodar; k=3 como secundário | **Sim** | Junto com o ponto 8 | Baixo |
| 29 | Q7: só como contexto de par na ficha do lote ou processo, nunca na ficha da empresa, com texto fixo e registro de acesso | **Sim**, decisão do usuário | Hoje o sinal não aparece em lugar nenhum. Se for mostrar, este é o formato | Médio |
| 30 | Publicar o resultado nulo | **Sim** | Já publicado no documento 18 e no painel de auditoria | Feito |
| 31 | Governança: regra do código fora do documento; teste por regra | **Sim** | Documentar as duas regras (menor proposta; exatamente duas) e criar teste com identificador de regra. O projeto já tem catálogo de regras no painel de auditoria; falta a ligação regra→teste | Baixo-médio |

## Onde o consultor errou ou foi além do que temos

- O ponto 4 parte de uma premissa que não vale para propostas (verificado).
- Os pontos 14 e 5 criticam coisas que já fazemos (exclusão só de sanção vigente; revisão manual dos pares fortes), mas o dossiê não explicou. **A lição vai para a skill:** o dossiê deve dizer o que já se faz contra cada viés óbvio.
- "Fonte" CADE e TCE-RJ: a existência e o formato não foram verificados por ninguém ainda.

## Proposta de ordem (para o usuário decidir)

1. **Correções de texto e checagens baratas** (pontos 1, 9, 14, 16, 18, 31): documento 18, dossiê e regras.
2. **Medições por par** (pontos 3, 7, 11, 12, 22, 24), com a grade e os testes de falsificação (pontos 8, 28). É a resposta ao centro da crítica.
3. **Fênix datada no score** (ponto 27): decisão de peso do usuário.
4. **Recoleta com horário dos lances** (L7): cerca de 27 horas; só depois do passo 2 mostrar que o par é a unidade certa.
5. **Desfecho contínuo e rótulos de cartel** (pontos 20, 21): frente própria, de semanas.
