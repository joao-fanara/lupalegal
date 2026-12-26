# Cláusulas de habilitação: o texto exige, nega ou adia? (23/12/2026)

Teste isolado. `tools/clausulas.py` lê o texto de um edital e localiza sete exigências de habilitação: certidão de protesto, certificado de boas
práticas, alvará, idoneidade financeira, capital integralizado, licença ambiental e limitação de atestados. A saída é uma **pergunta para quem lê
o edital**. As sete podem ser legítimas: citar uma delas não é irregularidade. Nada aqui entra em score, banco, tela ou cron.

## Por que regras, e não o HelBERT

O [HelBERT](https://huggingface.co/tcepi/helbert-base) foi testado em 23/12/2026 e **não foi adotado**. O resultado negativo fica registrado:

| No teste oficial do `tcepi/bidCorpus`, 182 seções | F1 ponderado |
|---|---|
| Sete expressões regulares | 96,5 |
| TF-IDF com regressão logística, treino inteiro | 87,0 |
| TF-IDF, mesma amostra do HelBERT (400 seções) | 73,9 |
| HelBERT base congelado com regressão logística (400 seções) | 66,8 |

O modelo foi usado sem ajuste fino, então isso não contradiz os números do artigo (DOI 10.5753/jbcs.2026.5511), que são de outra variante. A versão
LSG exige código próprio não revisado, e o classificador publicado não tem licença nem ficha: não foram executados. Só se reabre a decisão com 30 ou
mais editais do Rio rotulados por pessoa **e** um modelo ajustado que supere as regras neles.

Os 96,5 das regras escondiam três defeitos: acusavam a exigência negada, a dispensada e a adiada, e a regra de atestados não funcionava.

## Como lê

- Quatro estados: `EXIGIDO`, `NEGADO` (inclui dispensa a todos), `ADIADO` (só vencedor ou contratado) e `INCONCLUSIVO` (revisão). O que não aparece é `NAO_CITADO`.
- **Dúvida nunca vira exigência.** Menção solta, "se couber", texto cortado e trechos que se contradizem vão para revisão.
- Contexto: oração, frases vizinhas, título da seção, cabeçalho de lista, tabela, pergunta e resposta, errata, impugnação e remissão entre edital e anexo.
- **Alerta** só com trecho literal conferido no texto, documento, página e regra. Sem um deles, vai para revisão.
- Limitação de atestados: dois ou mais, um máximo, ou soma proibida. "Soma aceita com condição" é registrada à parte e não indica irregularidade.

## Resultado às cegas: meta não atingida

Esta é a primeira medida, da versão `3f3253f`. A versão atual teve uma segunda, também abaixo da meta: [clausulas-rodada-2.md](clausulas-rodada-2.md).

Meta e contas foram fixadas antes, em [clausulas-criterios.md](clausulas-criterios.md). Regras congeladas no commit `3f3253f`; só depois dois autores de IA, sem acesso
às regras, escreveram 336 casos inventados. Eles foram medidos uma única vez.

| 140 exigidos, 196 dos demais | Versão do PR 12 | **Versão nova** | Meta |
|---|---|---|---|
| Sensibilidade de ponta a ponta | 116 de 140, 82,9% (75,8 a 88,2) | **112 de 140, 80,0%** (72,6 a 85,8) | 90% ou mais |
| Alarme falso | 109 de 196, 55,6% (48,6 a 62,4) | **21 de 196, 10,7%** (7,1 a 15,8) | abaixo de 10% |
| Alarme falso só em negado e adiado | 63 de 140, 45,0% (37,0 a 53,3) | **14 de 140, 10,0%** (6,1 a 16,1) | abaixo de 10% |
| Precisão dos alertas | 116 de 225, 51,6% | **112 de 133, 84,2%** (77,1 a 89,4) | sem meta |

Entre parênteses, intervalo de 95%. **O alarme falso caiu a um quinto; a sensibilidade não melhorou** e ficou longe da meta. A versão do PR 12 não tem estado de dúvida.
Abstenção: 56 de 336, 16,7%; cobertura, 83,3%. Só entre os decididos, a sensibilidade é 112 de 132, 84,8%, número que não vale para a meta.
Por autor: 53 de 70 e 13 de 98 com um; 59 de 70 e 8 de 98 com o outro. Nenhum conjunto atinge as duas metas.

Pela regra registrada antes, a medida **para aqui**: não há ampliação nem segunda tentativa com regra mudada.

| Certo \ lido | EXIGIDO | NEGADO | ADIADO | INCONCLUSIVO | NAO_CITADO |
|---|---|---|---|---|---|
| EXIGIDO | **112** | 7 | 3 | 8 | 10 |
| NEGADO | 10 | **58** | 1 | 5 | 6 |
| ADIADO | 4 | 0 | **51** | 4 | 1 |
| INCONCLUSIVO | 7 | 2 | 1 | **39** | 7 |

| Exigência | Vistas, de 20 | Alarme falso, de 28 |
|---|---|---|
| Certidão de protesto | 19 | 1 |
| Licença ambiental | 18 | 3 |
| Boas práticas | 17 | 2 |
| Alvará | 17 | 4 |
| Idoneidade financeira | 16 | 2 |
| Capital integralizado | 14 | 6 |
| **Limitação de atestados** | **11** | 3 |

### Por que errou

| Exigências perdidas: 28 | |
|---|---|
| Forma de escrever que a regra não conhece (saiu `NAO_CITADO`); 6 das 10 são de atestados | 10 |
| Pedido reconhecido só em parte, mandado para revisão | 8 |
| Negação ou prazo que falava de outro documento | 7 |
| "Não pode somar; um único atestado" lido como sem limitação | 3 |

| Alarmes falsos: 21 | |
|---|---|
| Dúvida lida como ordem ("quando couber" no começo da frase, contrato social que "deverá trazer" o capital) | 5 |
| Lista ou quadro cujo título ou marca nega os itens | 5 |
| Revogação dentro de resposta ou de decisão de recurso | 4 |
| Entrega adiada não percebida | 4 |
| Edital e anexo em contradição, sem notar o conflito | 2 |
| Negação da consequência ("não será por isso inabilitada") | 1 |

Regra escrita à mão acerta o que já viu: nos 1.596 casos de desenvolvimento vê 95% ou mais e quase não acusa à toa, mas em redação nova perde 1 em cada 5. Nos seis
ensaios, sempre na primeira leitura, a sensibilidade ficou entre 74% e 90%. Escrever mais regras deve render pouco.

## Outras medidas

- **`bidCorpus`, 32 seções de avaliação que não repetem o treino:** alvará 10 de 16, com 1 alarme; licença ambiental 5 de 7; boas práticas 3 de 4; capital 3 de 4, com 1 alarme.
  A versão anterior via 15, 6, 4 e 4. O rótulo diz "o documento é citado", e a versão nova manda para revisão a citação sem ordem; o texto do conjunto perdeu títulos e quebras.
  Atestados, protesto e idoneidade não têm positivo ali.
- **Medidas anteriores às cegas** (77 negações por conjunto): regras do piloto, 64 e 69 alarmes; versão 1, 8; versão 2, 26.
- **Caso de calibração G3:** nenhum alerta. Continua inconclusivo e fora de qualquer taxa. ALICE não foi executado.

## Limites

- **Não há medida em edital do Estado do Rio.** Nada pode ser implantado antes da [revisão humana](clausulas-revisao-humana.md).
- Os casos são texto de IA, difíceis de propósito: servem para comparar versões e achar defeito, não para estimar a taxa em edital real. O rótulo também é de IA.
- Os autores não abriram o código, mas viam títulos de commit no contexto. Eles apontaram 20 casos com rótulo discutível; nenhum rótulo foi mudado.
- Todos os casos cegos têm uma página por documento: quebra de página não foi medida. Imagem digitalizada não é lida.

## Refazer

```
python tools/medir_clausulas.py corpus train.csv validation.csv test.csv
python tools/medir_clausulas.py casos tests/fixtures/clausulas_casos.json --erros
python -m unittest tests.test_clausulas tests.test_medir_clausulas
```

O conjunto é `tcepi/bidCorpus` (Apache 2.0), revisão `7dd1c1fc`, baixado à parte. `clausulas_casos.json` traz só casos de desenvolvimento, já abertos. O conjunto cego
fica na cópia privada, com o hash.
