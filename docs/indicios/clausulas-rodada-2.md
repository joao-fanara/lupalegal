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
