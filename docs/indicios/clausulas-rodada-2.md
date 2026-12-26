# Cláusulas de habilitação, rodada 2: causas dos erros e correções (23/12/2026)

Trabalho de **desenvolvimento** sobre os 336 casos inventados já revelados na medida da versão `3f3253f`. Eles deixam de valer como teste: acertá-los agora não prova melhora.
Os textos ficam na cópia privada; aqui só entram códigos e causas. Os 30 editais do Rio e as 15 reservas continuam fechados.

## De onde vieram os erros

| Causa | Perdas | Corrigidas | Alarmes | Corrigidos |
|---|---|---|---|---|
| Limitação de atestados | 9 | 6 | 3 | 2 |
| Capital integralizado | 6 | 3 | 6 | 4 |
| Outras cinco exigências | 13 | 0 | 12 | 3 |
| **Total** | **28** | **9** | **21** | **9** |

**Atestados, 9 perdas.** Em três, "não pode somar, um único atestado" era lido como "basta um". Em seis, a redação não era reconhecida: coluna "quantidade", "atestado único",
"não inferior a dois" três subitens depois, "cada atestado isoladamente", quadro "mínimo 2 | máximo 4".

**Capital, 6 perdas.** Em três, a menção nem era vista, porque "capital" e "integralizado" estão em frases ou itens separados. As outras três: quadro com valor em reais por lote,
"a contratada manterá essa condição" lido como adiamento, e proibição que falava de faturamento.

**Abstenções, 56.** Em 39 a dúvida era a resposta certa. Das 17 restantes, 8 eram exigências (já contadas nas perdas), 5 negações e 4 adiamentos. Causas: menção sem palavra de ordem
conhecida, "vencedora" sem dizer quando, dispensa por lote, trechos que parecem contraditórios. Nenhuma regra foi afrouxada para reduzir abstenção.

## O que mudou

| Correção | Casos que a justificam | Par que não pode mudar |
|---|---|---|
| "Constar de um único atestado", "atestado único" e soma vedada são limitação | P149, P160, P165, Q151, Q157, Q158 | "não precisa constar de um único atestado" |
| Coluna "quantidade" com dois ou mais atestados | P155 | "2 vias" |
| "A contratada manterá essa condição" não adia | Q111 | "será cobrada somente da contratada" |
| Quadro de capital com valor por lote | Q101 | quadro que diz "na assinatura" |
| Contrato social que só descreve o capital vai para revisão | P118 | contrato social com capital mínimo |
| "Não se estabelece capital" conta como negação; com o edital pedindo, é conflito | P116 | |
| "Farão prova" é ordem | P112 | |
| Decisão que retira um item e mantém outro; impugnação da vedação de soma | P104, P154 | a mesma decisão com os itens trocados |
| "Quando couber" na abertura da frase vai para revisão | P044, Q141 | a mesma frase sem a ressalva |
| Título que nega a lista | P056, P102 | título que exige a lista |

Os testes estão em `RegressaoRodada2`, com frases novas. Nos 1.596 casos de desenvolvimento anteriores nenhuma resposta certa se perdeu.

## O que fica para revisão humana, sem regra

- **Sentido espalhado em itens diferentes** (P110, P157) ou em resposta que não repete o documento (P111, Q105): costurar frases distantes criaria alarme falso. Hoje esses casos
  saem como `NAO_CITADO`: **a regra não os vê e não os manda para revisão**. Por isso `NAO_CITADO` não pode ser apresentado como "o edital não exige".
- **Cada atestado avaliado isoladamente** (P159): equivale a proibir a soma, mas depende de interpretação.
- **Edital que não diz em que fase** (Q069): o rótulo é dúvida, a regra lê a ordem expressa. Uma pessoa precisa dizer qual leitura vale.
- **Consequência negada** (P132), **quadro de marcar numa linha só** (Q078) e **boato desmentido** (P163): um exemplo de cada não justifica regra.
- **Conflito entre edital e anexo, ou decisão que atinge só parte dos itens** (P087): segue para pessoa por definição.

## Medida às cegas da rodada 2: meta não atingida

Regras congeladas em `692f0d3`; 336 casos novos, de dois autores de IA novos (U e V), pedidos depois do commit e medidos **uma única vez**. As duas versões leram o mesmo conjunto.

| 140 exigidos, 196 dos demais | `3f3253f` | **Rodada 2** | Meta |
|---|---|---|---|
| Sensibilidade (abstido conta como perdido) | 120 de 140, 85,7% | **120 de 140, 85,7%** (79,0 a 90,6) | 90% ou mais: **não atinge** |
| Alarme falso | 14 de 196, 7,1% | **13 de 196, 6,6%** (3,9 a 11,0) | abaixo de 10%: atinge, mas o intervalo não sustenta |
| Alarme falso só em negado e adiado | 8 de 140, 5,7% | **8 de 140, 5,7%** (2,9 a 10,9) | abaixo de 10%: idem |
| Precisão dos alertas | 120 de 134, 89,6% | **120 de 133, 90,2%** (84,0 a 94,2) | sem meta |
| Abstenção | 57 de 336, 17,0% | **58 de 336, 17,3%** (13,6 a 21,7); cobertura 82,7% | sem meta |

**As correções não mostraram ganho em texto novo.** Nenhuma exigência a mais foi vista e nenhuma se perdeu; um alarme falso saiu (McNemar, p = 1), e num caso curto que repete texto
anterior (V078). As nove perdas corrigidas eram específicas daquelas frases. A diferença para os 80,0% e 10,7% de antes vem do conjunto, não da regra: a versão
antiga, sem mudança nenhuma, também foi melhor neste.

| Certo \ lido | EXIGIDO | NEGADO | ADIADO | INCONCLUSIVO | NAO_CITADO |
|---|---|---|---|---|---|
| EXIGIDO | **120** | 6 | 1 | 8 | 5 |
| NEGADO | 6 | **62** | 0 | 3 | 9 |
| ADIADO | 2 | 1 | **55** | 2 | 0 |
| INCONCLUSIVO | 5 | 1 | 0 | **45** | 5 |

| Exigência | Vistas, de 20 | Alarme falso, de 28 | Abstidos, de 48 |
|---|---|---|---|
| Certidão de protesto | 20 | 2 | 7 |
| Licença ambiental | 20 | 1 | 9 |
| Boas práticas | 18 | 1 | 12 |
| Idoneidade financeira | 17 | 4 | 6 |
| Capital integralizado | 16 | 2 | 12 |
| Alvará | 15 | 2 | 10 |
| **Limitação de atestados** | **14** | 1 | 2 |

Por autor: U, 58 de 70 e 11 de 98; V, 62 de 70 e 2 de 98. Nenhum dos dois chega a 90%.
Só entre os decididos, a sensibilidade é 120 de 132, 90,9%; não vale para a meta.

### Limites desta medida

- **Independência conferida, mas não total.** O registro de ferramentas mostra que cada autor só abriu a própria pasta. O contexto automático deles, porém, trazia títulos de commit e o
  pedido desta rodada, que cita atestados e capital como pontos fracos. Nenhuma regra, teste ou caso anterior apareceu.
- 13 casos curtos repetem texto de conjuntos anteriores. Decidido antes de medir: ficam na conta principal. Sem eles, 113 de 133 (85,0%) e 13 de 190 (6,8%).
- Os autores apontaram 12 rótulos discutíveis. Nenhum foi mudado.
- Foi a segunda tentativa. Texto e rótulo são de IA: não estimam o desempenho em edital real.

## Conclusão

A rodada para aqui, como registrado antes. Escrever mais regras a partir de frases erradas não melhora a leitura de frases novas; repetir o ciclo só ajustaria a versão aos casos. O próximo
dado útil é a [revisão humana](clausulas-revisao-humana.md) dos editais do Rio. Os 336 casos novos passam a ser desenvolvimento e não servem mais de teste.
