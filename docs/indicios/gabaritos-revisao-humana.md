# Gabaritos: roteiro da revisão humana (22/12/2026)

Para quem vai conferir um caso antes de ele poder ser medido. Complementa a [metodologia](gabaritos-metodologia.md). A pessoa confere documentos e
ligações; **não julga se houve irregularidade**.

## Quem e onde

- Uma pessoa que abra os documentos de origem. IA pode separar links e trechos, mas não assina.
- Quem montou o caso não deve ser o único a conferir. Se for, anote isso.
- A ficha preenchida, com o nome de quem conferiu, é **privada**: `docs/indicios/casos/`, fora do Git.

## Passos

Responda **sim**, **não** ou **não dá para saber**. A terceira é resposta válida e deixa o caso inconclusivo.

1. **Rótulo.** O documento existe na fonte oficial, com a data e o número anotados?
2. **Natureza.** É decisão, achado técnico ou só alegação? Cautelar e abertura de inquérito são alegação. Confira se houve decisão posterior.
3. **Primeiro ato público.** Há ato de apuração anterior ao anotado? Se houver, o corte muda.
4. **Fato.** O documento afirma o fato, ou ele foi deduzido? Deduzido não entra.
5. **Explicação contrária.** A versão do órgão ou da empresa está anotada?
6. **Ligação.** Para cada evidência, a mesma chave aparece escrita nos dois documentos? Parecido não basta.
7. **Disponibilidade.** O que prova que a evidência era pública até o corte? Sem prova, `null`.
8. **Independência.** O caso inspirou alguma regra? Se inspirou, é calibração.

Faça os oito **antes** de saber se algum sinal disparou.

## Ficha

| Campo | Conteúdo |
|---|---|
| Caso | identificador neutro (G01) |
| Quem conferiu e quando | nome e data; só na cópia privada |
| Montou o caso? | sim ou não |
| Respostas de 1 a 8 | sim, não ou não dá para saber, com o link e a página |
| Correções | o que estava errado e como ficou |
| Resultado | liberado para medição, inconclusivo ou recusado |

## Depois

- **Liberado:** `medido: true` só nos fatos conferidos. Isso permite medir; acerto ou falha ainda exige prova da data e detector reproduzido.
- **Inconclusivo:** continua `medido: false`, fora da taxa, com o que falta anotado.
- **Recusado:** sai do conjunto, com o motivo na ficha. Caso não é retirado por ter dado resultado ruim.
- Discordância entre duas pessoas é registrada e deixa o fato inconclusivo até ser resolvida.
