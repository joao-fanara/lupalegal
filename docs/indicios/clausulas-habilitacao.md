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

## O que mudou

- Cada trecho recebe um estado: `exigida`, `negada` ou `adiada` (só para o vencedor ou contratado). Só `exigida` vira pergunta.
- Na dúvida, fica `exigida`. Dispensa parcial ("salvo", "para microempresas") também.
- Dupla negação ("não será dispensada"), oração vizinha e lista aberta por dois-pontos são tratadas.
- **Limitação de atestados** agora segue a definição do artigo: dois ou mais atestados, um máximo, ou soma proibida. Pedir um atestado, aceitar a soma
  e numerar item de lista não contam. Aceitar a soma **com condição** (só serviços simultâneos) também não conta; quem revisar deve anotar o caso.
- "Boas práticas de engenharia" deixou de ser lida como certificado.

## Medida

### Controles às cegas

Dois conjuntos de 126 trechos inventados, cada um escrito por um agente de IA que não conhecia as regras. As regras foram congeladas em commit antes
de abrir cada conjunto (`c643b3e` e `7c04ab9`), e ele só foi usado uma vez como medida.

| Conjunto, na primeira abertura | Exigência vista | Alarme falso em negada, dispensada, adiada ou sem limitação |
|---|---|---|
| 1º, regras do piloto | 46 de 49 | 64 de 77 |
| 1º, versão 1 | 44 de 49 | 8 de 77 |
| 2º, regras do piloto | 44 de 49 | 69 de 77 |
| **2º, versão 2** | **46 de 49** | **26 de 77** |

**O número que vale é o da última linha**: em redação nova e difícil, cerca de um terço das negações ainda passa como exigência. Por situação: negada
12 de 28, dispensada 3 de 21, adiada 11 de 24, sem limitação 0 de 4. Depois dele, a versão 3 corrigiu parte dos erros (0 de 77 no 1º conjunto e 17
de 77 no 2º), mas esses conjuntos já estavam abertos: isso é **teste de regressão**, não desempenho. A versão 3 não tem medida independente.

### Conjunto rotulado por pessoas (`bidCorpus`, configuração gold)

- **Ajuste:** só na parte de treino (1.454 seções). Limitação de atestados: antes, 5 de 34 vistos e 43 alarmes; agora, 34 de 34 e 12 alarmes. Dos 12, 11
  pedem dois ou mais atestados, um máximo ou proíbem a soma, e o rótulo está em branco; o outro proíbe somar só períodos simultâneos. Parece omissão do
  rótulo, mas ninguém revisou, e os rótulos não foram alterados.
- **Avaliação:** validação e teste, 364 seções. Saíram as que repetem o treino ou outra já aceita: metade ou mais das sequências de cinco palavras da
  menor das duas. **Restaram 32.**

| Nas 32 seções | Positivos | Vistos | Alarme falso |
|---|---|---|---|
| Alvará | 16 | 15 | 1 |
| Licença ambiental | 7 | 6 | 0 |
| Boas práticas | 4 | 4 | 0 |
| Capital integralizado | 4 | 4 | 1 |
| Protesto, idoneidade financeira | 0 | sem medida | 0 |
| Limitação de atestados | 0 | sem medida | 0 (antes, 2) |

Com corte mais frouxo (repetição de 80%), restam 91 seções e o quadro não muda: nenhum positivo de atestados nem de idoneidade financeira.

## Limites

- **Não há medida em edital do Estado do Rio.** Nenhuma taxa pode ser anunciada antes da [revisão humana](clausulas-revisao-humana.md).
- O rótulo do `bidCorpus` diz "o documento é citado", inclusive quando o texto o dispensa. Ele **não mede negação**; só os controles inventados medem.
- As duas partes de avaliação já tinham sido vistas, em contagem agregada, no piloto. Não são inéditas.
- O conjunto está sem acento, com pontuação perdida, e é anterior à Lei 14.133 na maior parte.
- Os controles são texto de IA. Servem para achar defeito, não para estimar frequência em edital real.
- A leitura é por frase. Escapam: negação em outra frase, "a exigência foi suprimida", pergunta e resposta, "limitados a 3 atestados", tabela e imagem.

## Refazer

```
python tools/medir_clausulas.py corpus train.csv validation.csv test.csv
python tools/medir_clausulas.py controles tests/fixtures/clausulas_controles.json
python -m unittest tests.test_clausulas tests.test_medir_clausulas
```

O conjunto é `tcepi/bidCorpus` (Apache 2.0), revisão `7dd1c1fc`, baixado à parte. Controles B001 a B126: 1º conjunto; C001 a C126: 2º.
