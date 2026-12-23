# Plano de revisão humana: 30 ou mais editais do Rio (23/12/2026)

Para saber se `tools/clausulas.py` funciona em edital do Estado do Rio. **Nada foi rotulado ainda.** Até o fim do plano, nenhum desempenho é anunciado.
Regras e medidas atuais: [clausulas-habilitacao.md](clausulas-habilitacao.md).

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
| exigida | o licitante precisa apresentar para se habilitar, mesmo que haja exceção para alguns |
| negada | o texto diz que não pede, dispensa a todos ou proíbe pedir |
| adiada | só o vencedor ou contratado apresenta, depois |
| não citada | não aparece |
| não dá para saber | texto contraditório, ilegível ou que remete a documento não publicado |

Anotar a página e o item. Se houver respostas diferentes para o mesmo documento, vale `exigida` e a contradição vai para a observação. Em atestados, usar
`exigida` para dois ou mais, máximo ou soma proibida, e anotar à parte "soma aceita com condição". **Não julgar se a exigência é legal.**

## Ficha

`edital;revisor;data;exigencia;resposta;pagina;item;observacao`, uma linha por exigência (7 por edital, 210 por revisor nos 30). O campo revisor leva um
código; o nome fica só na cópia privada.

## Ordem

1. Treino com 3 editais fora da amostra, para acertar o entendimento das definições. Depois disso, as definições não mudam.
2. Congelar as regras em commit e anotar o hash.
3. As duas leituras; calcular a concordância **antes** de conversar.
4. Desempate. Fechar e guardar o hash da planilha.
5. Só então rodar as regras, uma vez, e publicar o agregado, bom ou ruim.

## Contas

- Concordância entre revisores: percentual e kappa de Cohen por exigência. Kappa abaixo de 0,6 pede rever a definição, não a regra.
- Por exigência: positivos, vistos, alarmes falsos e não vistos, em contagem, com intervalo de Wilson de 95%.
- **Menos de 5 positivos: sem taxa.** Só a contagem.
- "Não dá para saber" sai da conta e aparece à parte.

Limite conhecido de antemão: 30 editais são poucos para exigência rara. Zero erro em 30 ainda é compatível com cerca de 10% de erro. Se faltarem positivos,
pode-se rotular uma segunda amostra, escolhida por objeto (saúde, resíduos, obras), **sempre relatada separada** da primeira.

## O que decide

Os cortes abaixo são proposta e precisam ser aprovados **antes** da leitura.

- **Seguir** para teste interno, como pergunta: nenhuma exigência negada ou adiada lida como exigida em mais de 1 edital em cada 10, e 90% ou mais das exigidas vistas.
- **Corrigir** e repetir com amostra nova: abaixo disso. A amostra usada vira ajuste e não mede mais.
- **HelBERT:** só se reabre com esta amostra pronta e um modelo ajustado que supere as regras nela.
