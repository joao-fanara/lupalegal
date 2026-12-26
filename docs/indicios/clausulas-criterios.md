# Cláusulas de habilitação: critérios de medida, registrados antes (23/12/2026)

Escrito e guardado em commit **antes** de refazer as regras e de gerar o conjunto cego. Mudança depois disso só com nova data e motivo, no fim do arquivo.

## Meta

Alarme falso **abaixo de 10%** e sensibilidade de **90% ou mais**. É o mínimo para avaliar. **Não autoriza produção.** Qualquer implantação depende de a meta ser
comprovada em amostra humana representativa e de decisão do responsável pelo projeto.

## Estados e alerta

`EXIGIDO`, `NEGADO` (inclui dispensa a todos), `ADIADO` e `INCONCLUSIVO` (vai para revisão humana). Incerteza nunca vira exigência. O que não aparece é `NAO_CITADO`.
**Alerta** é só o `EXIGIDO` com trecho literal conferido no documento, nome do documento, página e regra. Sem isso, vai para revisão.

## Contas

Unidade: uma exigência num edital (ou num caso inventado).

| | Alerta | Sem alerta (inclui abstenção) |
|---|---|---|
| Certo: EXIGIDO | TP | FN |
| Certo: outro estado | FP | TN |

- Alarme falso = FP/(FP+TN). Sensibilidade de ponta a ponta = TP/(TP+FN): **exigência que a regra manda para revisão conta como perdida**. Precisão = TP/(TP+FP).
- Abstenção = parte lida como `INCONCLUSIVO`. Cobertura = 1 menos abstenção. Também sai a sensibilidade só entre os casos decididos, sem valer para a meta.
- `NAO_CITADO` é negativo fácil e baixaria o alarme falso à toa. **A meta vale sem ele**; a conta com ele sai à parte.
- Alarme falso só em `NEGADO` e `ADIADO` também precisa ficar abaixo de 10%.
- Intervalos de Wilson de 95%. Na amostra humana, também por reamostragem de editais, porque as sete respostas de um edital não são independentes.
- Matriz completa de estados e resultado por exigência. Exigência com menos de 5 positivos ou 5 negativos: só contagem.

## Conjunto cego de texto inventado

- Dois autores de IA que não conhecem as regras, 168 casos cada (24 por exigência): 140 `EXIGIDO` e 196 dos demais. Pedido só depois do commit congelado.
- Nenhum caso vem dos conjuntos já abertos (B, C) nem dos de desenvolvimento (D, E).
- Aberto uma vez. Rótulo do autor não é corrigido depois de ver o resultado; dúvida é relatada à parte, sem mudar denominador.
- **Atinge** a meta: as estimativas passam. **Sustenta** a meta: o limite superior do alarme falso fica abaixo de 10% e o inferior da sensibilidade, em 90% ou mais.
- Atinge e não sustenta: uma ampliação, de mais dois conjuntos iguais, com as mesmas regras, somando tudo. Não atinge: para e relata. Não há segunda tentativa com regra mudada.

## Amostra humana

- 30 titulares e 15 reservas já sorteados. Ninguém lê os textos, nem roda regra neles, até as fichas estarem fechadas.
- A meta só se considera **comprovada** se o intervalo a sustentar. Referência de tamanho: com zero erro, bastam 35 positivos e 35 negativos citados; com um erro em cada
  grupo, 53; com quatro em cada, 99.
- Se faltar: seguir o mesmo sorteio, na mesma ordem, em blocos de 30 editais, até 120. Os já lidos continuam na conta. Reserva só substitui edital inválido.
- Se 120 não bastarem para uma exigência, ela fica "sem prova", e a meta vale só para as que a sustentarem.
- Olhar o resultado a cada bloco aumenta a chance de acerto por sorte: relatar quantos blocos foram olhados.

## Fora da taxa

O caso de calibração G3 segue inconclusivo e fora. ALICE não foi executado. HelBERT não foi adotado.

## Adendo de 23/12/2026: rodada 2, registrado antes da medida

Motivo: a versão `3f3253f` não atingiu a meta, e o responsável pelo projeto pediu uma rodada curta de correção com, no máximo, uma nova medida. O resultado anterior não muda.

- **Continuam iguais:** meta, contas, denominadores, intervalos e composição (dois autores, 168 casos cada, 140 `EXIGIDO` e 196 dos demais). Abstido conta no denominador.
- **Congelamento:** o conjunto só é pedido depois do commit que traz este adendo. As regras não mudam entre o commit e a medida.
- **Independência:** autores de IA novos, sem ler nem listar arquivos do projeto. O registro de ferramentas de cada um é conferido **antes** de abrir os casos. Quem tiver acessado
  regra, teste, documento ou caso anterior tem o conjunto descartado sem medir. Se sobrar um só, mede-se ele e o resultado sai como parcial. Se nenhum, não há medida.
- **Conferência antes de medir:** só formato, contagens e repetição de texto de conjuntos anteriores (metade ou mais das sequências de 5 palavras). Nenhum rótulo é corrigido.
- **Comparação:** a versão `3f3253f` é medida no mesmo conjunto novo. A diferença entre versões sai em casos ganhos e perdidos, com teste exato de McNemar. Comparar com os
  80,0% e 10,7% de antes não vale, porque os conjuntos são outros.
- **Uma medida.** Seja qual for o resultado, para aí: sem ampliação e sem nova correção seguida de medida nesta rodada. É a segunda tentativa, o que aumenta a chance de acerto por
  sorte, e isso será dito junto do resultado.
- Texto de IA com rótulo de IA não comprova a meta. Só a amostra humana comprova.
