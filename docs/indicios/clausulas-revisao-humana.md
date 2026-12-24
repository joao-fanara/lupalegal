# Plano de revisão humana: 30 ou mais editais do Rio (23/12/2026)

Para saber se `tools/clausulas.py` funciona em edital do Estado do Rio. **Nada foi rotulado ainda.** Até o fim do plano, nenhum desempenho é anunciado.
Regras e medidas atuais: [clausulas-habilitacao.md](clausulas-habilitacao.md). Meta e contas: [clausulas-criterios.md](clausulas-criterios.md).

## Antes de começar

A versão atual **não atingiu a meta** nem em texto inventado (sensibilidade de 85,7% e alarme falso de 6,6% na [rodada 2](clausulas-rodada-2.md)).
As perdas incluem exigência que a regra nem vê: o revisor lê o edital inteiro, e `NAO_CITADO` da regra nunca dispensa a leitura. Rotular vale assim mesmo: é a única forma de saber como são os editais reais, e as fichas
servem para medir qualquer versão futura. Mas rodar esta versão gasta a amostra: decidir antes se ela será a medida.

## Amostra

- **Universo:** pregões e concorrências eletrônicas de órgãos estaduais do Rio publicados no PNCP em outubro e novembro de 2026.
- **Sorteio:** ao acaso, com semente fixa e no máximo 3 por unidade compradora, sem olhar o texto nem o resultado das regras. 30 titulares e 15 reservas, em ordem.
  O limite é por unidade, e não por CNPJ, porque quase todo o Executivo compra com o mesmo CNPJ. Sai quem o PNCP marca como estadual sem ser.
- **Fora:** todo edital já usado para escrever ou ajustar regra ou protótipo.
- **Troca:** só entra reserva, na ordem, se o edital não abrir, não tiver habilitação ou repetir outro da amostra (mesma medida de repetição). O motivo é anotado.
  Edital digitalizado em imagem fica, com a anotação "a regra não lê".
- A lista, com números reais, é privada e fica fora do Git.

## Quem

Duas pessoas, cada uma sozinha, sem ver a resposta da outra nem a das regras. Uma terceira decide as divergências. IA pode separar o PDF por páginas,
mas **não rotula, não sugere e não desempata**. Quem escreveu as regras não rotula.

## O que responder

Para cada edital e cada uma das sete exigências, lendo a habilitação e os anexos a que ela remete:

| Resposta | Quando |
|---|---|
| EXIGIDO | o licitante precisa apresentar para se habilitar, mesmo que haja exceção para alguns |
| NEGADO | o texto diz que não pede, dispensa a todos, proíbe pedir ou retirou o pedido |
| ADIADO | só o vencedor ou contratado apresenta, depois |
| INCONCLUSIVO | trechos que se contradizem, "poderá ser exigido", "se couber", menção sem pedido, texto ilegível ou documento não publicado |
| NAO_CITADO | não aparece |

Contradição entre edital e anexo é `INCONCLUSIVO`, e não exigência. Menos em `NAO_CITADO`, copiar o trecho e anotar documento, página e item. Em atestados, `EXIGIDO` é
limitação em vigor: dois ou mais, máximo ou soma proibida. **Não julgar se a exigência é legal.**

## Fichas

Prontas e em branco, na cópia privada: revisor A, revisor B (210 linhas cada) e desempate. Colunas: `ordem;edital;link;revisor;data;exigencia;resposta;documento;pagina;item;trecho_copiado;excecao_ou_condicao;soma_de_atestados;observacao`.

- `soma_de_atestados`: `aceita`, `aceita com condição`, `proibida` ou `não trata`. É registro à parte e não muda a resposta nem indica irregularidade.
- O campo revisor leva um código (A, B, C). Os nomes ficam só na cópia privada. **Nenhum revisor foi escolhido ainda.**
- Um programa confere se as fichas estão completas, calcula a concordância e passa ao desempate só as linhas divergentes, sem mostrar as duas respostas.

## Ordem

1. Treino com 3 editais fora da amostra, para acertar o entendimento das definições. Depois disso, as definições não mudam.
2. Congelar as regras em commit e anotar o hash.
3. As duas leituras; calcular a concordância **antes** de conversar.
4. Desempate. Fechar e guardar o hash da planilha.
5. Só então rodar as regras, uma vez, e publicar o agregado, bom ou ruim.

## Contas

- Concordância entre revisores: percentual e kappa de Cohen por exigência. Kappa abaixo de 0,6 pede rever a definição, não a regra.
- Alarme falso, sensibilidade, abstenção e intervalos: como em [clausulas-criterios.md](clausulas-criterios.md). Exigência com menos de 5 positivos ou 5 negativos: só contagem.
- Também sai a conta por edital, porque as sete respostas do mesmo edital não são independentes.

## Tamanho

30 editais são o começo, não a prova. Zero alarme em 30 negativos ainda é compatível com 11% de alarme falso. E quase tudo deve cair em `NAO_CITADO`, que não conta para a meta.
Se o intervalo não sustentar a meta, seguir o mesmo sorteio em blocos de 30, até 120. Amostra escolhida por objeto (saúde, resíduos, obras) pode
ajudar em exigência rara, mas é **sempre relatada separada**, porque não representa o conjunto.

## O que decide

Meta aprovada pelo responsável em 23/12/2026: alarme falso abaixo de 10% e sensibilidade de 90% ou mais. É critério mínimo de avaliação, **não autoriza produção**.

- **Comprovada:** o intervalo sustenta a meta. O resultado vai ao responsável, que decide o próximo passo.
- **Não comprovada:** ampliar a amostra como acima.
- **Reprovada:** corrigir e repetir com amostra nova. A amostra usada vira ajuste e não mede mais.
- **HelBERT:** só se reabre com esta amostra pronta e um modelo ajustado que supere as regras nela.
