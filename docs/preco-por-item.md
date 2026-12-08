# Preço por item no SIGA — vale a pena como indicador?

**Data da medição:** 30/11/2026
**Fonte:** `ITENS_CONTRATOS.CSV` e `CONTRATOS.CSV`, de dentro do `CONTRATOS.zip` do Portal de Compras do Estado
(arquivos de 30/11/2026). 345.816 linhas de item, 131.323 contratações.
**Como reproduzir:** `python tools/doerj_preco_item.py --medir --zip <CONTRATOS.zip>`
**Decisão que este texto fecha:** manter o schema da migração 054, **não** transformar preço em fator do score e
**não** publicar "excesso em reais" enquanto a embalagem não for normalizada.

## O que a base entrega

| | |
|---|---|
| Contratações com item | **131.323 de 131.323** (100%) |
| Valor coberto | R$ 141,76 bi de R$ 141,76 bi |
| Itens de material (elemento 339030 / 449052) | 270.753 linhas — 78,3% dos itens |
| Valor de material sobre o valor somado dos itens | **R$ 22,28 bi de R$ 129,29 bi — 17,2%** |

A cobertura é ótima: toda contratação do SIGA tem item. O problema não é cobertura.

## O que o sinal mostra

Regra medida: mesmo `ID Item`, mesmo ano, preço unitário **3 vezes ou mais** a mediana, entre itens com **5 ou mais
compras** no Estado naquele ano.

| | |
|---|---|
| Itens nessa condição | **1.293**, em 753 contratações |
| Erro de digitação (quantidade 1 ou preço unitário acima de R$ 100 mil) | 209 |
| Razão perto de potência de 10 (suspeita de caixa × unidade) | 46 (3,6%) |
| Restante | 1.038 |

O restante deveria ser o achado. Não é:

```
1877x  Máscara cirúrgica descartável   R$ 225,00   mediana R$ 0,12
 798x  Compressa de gaze               R$  27,94   mediana R$ 0,04
 536x  Lápis preto                     R$  59,00   mediana R$ 0,11
```

Máscara a R$ 225 não é máscara cara: é **caixa fechada**, vendida como um item, contra a mediana por unidade. O mesmo
vale para gaze, ponteira de pipeta, microtubo e envelope. O código do catálogo (`ID Item`) não carrega a embalagem, e
é ela que muda a unidade — não o preço.

A marca de "potência de 10" pega apenas 3,6%, porque caixa de 50 é 50×, pacote de 100 é 100×, e nenhum dos dois é 10×.

## O número que não pode ser publicado

Somando `(preço pago − mediana) × quantidade` em todos os 1.293 itens, chega-se a **R$ 154,3 milhões** de "excesso".
É ficcional: some embalagem, erro de digitação e item mal cadastrado na mesma conta. Fica registrado aqui justamente
para que ninguém o cite como sobrepreço medido.

## Por que também não cobre o dinheiro que interessa

Material é 78% das linhas e só **17,2% do valor**. Obras, manutenção predial e serviços — onde estão os contratos
grandes deste portal — **não têm item comparável**. Um indicador de preço, mesmo perfeito, olharia um sexto do valor.

## O que faria o indicador valer

1. **Normalizar a embalagem.** Extrair da descrição ("caixa com 50", "pacote", "unidade", "rolo") o multiplicador e
   comparar preço por unidade elementar.
2. **Comparar dentro do órgão**, onde a convenção de compra é estável, antes de comparar com o Estado inteiro.
3. **Descer do `Elemento` para o `Subelemento`** (33903006, 33903020…), que é catalogação mais fina.
4. **Piso de observações mais alto** que 5 compras por item e ano: mediana com 5 pontos oscila demais.

Sem os quatro, a fila de 1.038 é ruído com aparência de achado — e falso positivo, neste projeto, é acusação injusta.

## O que fica no repositório

- `backend/db/054-siga-item.sql` e as tabelas `siga_item` / `siga_item_preco` no `instalar.sql`: schema pronto, sem
  carga e sem uso. Não há custo em tê-lo, e o dado é o melhor que existe para preço no Estado.
- `tools/doerj_preco_item.py`: a medição acima, reproduzível, sem banco e sem rede.
- `siga_item_preco.suspeita_unidade`: a coluna existe, mas sozinha não separa embalagem de sobrepreço — o que separa
  é a normalização descrita acima.

**Não** existe fator de score, **não** existe tela e **não** existe número de excesso publicado. Quando houver
normalização de unidade e uma amostra conferida à mão, esta decisão se revê — com o mesmo procedimento das outras:
medir o topo da fila antes de ligar o fator.
