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

## Revisão de 09/12/2026: o preço que vale medir é o da licitação, não o do item

Duas medições novas, sobre os arquivos do SIGA de 09/12/2026:

1. **A embalagem não está no catálogo.** Cada `ID Item` corresponde a um único código detalhado (67.870 IDs, só 1 com dois códigos), e o campo "Fornecimento" da descrição aparece em 31% dos itens, quase sempre como "unidade". Não há onde buscar a embalagem fora do texto livre. Refeita a conta com piso de 10 compras: 5.044 itens a 3× a mediana ou mais; 4.259 com cara de digitação, 403 em múltiplo de embalagem comum e 382 restantes, quase todos hortifrúti e papelaria de poucos reais. A decisão de 30/11 fica de pé.
2. **O desconto sobre o estimado separa competição de ausência dela, e cobre obra e serviço.** Em 24.678 licitações com valor estimado e homologado, a razão homologado/estimado cai com o número de participantes:

| Participantes | Licitações | Razão mediana | Desconto abaixo de 2% |
|---|---|---|---|
| 1 | 2.915 | 0,986 | 55% |
| 2 | 2.901 | 0,953 | 39% |
| 3 | 2.865 | 0,894 | 28% |
| 4 | 2.481 | 0,844 | 19% |
| 5 | 2.197 | 0,824 | 16% |
| 8 ou mais | 7.987 | 0,704 | 5% |

**Próximo passo:** candidato a fator "desconto quase nulo" (homologado ≥ 98% do estimado com 2 ou mais participantes, que é onde a falta de desconto deixa de ser explicada pela falta de concorrente). Só vira fator depois de passar pelo teste retroativo com o rótulo de fraude R5, descontado o volume. Ressalva conhecida: estimado de ata de registro de preço é teto, não previsão, e precisa ser medido à parte.

**Resultado (09/12/2026):** o candidato não passou no teste retroativo. Entre empresas que venceram licitação elegível, a razão de risco ficou em 0,85 a 1,21, com intervalos que cruzam 1, para fraude e para sanção (documento 18). Não vira fator.

## Piloto de 09/12/2026: itens de unidade inequívoca contra referência

Combustível contra a média mensal da ANP no Estado e papel A4 contra a mediana do próprio ano (detalhe e gráfico em `docs/fluxos/18-medicoes.md`, "Piloto de preço: combustível e papel A4").

- **Combustível:** 328 de 331 linhas são de empresas de gestão de abastecimento por cartão. O preço do SIGA é o estimado da ata, copiado em cada adesão (R$ 6,113 na ata de 2022, igual à média da ANP de julho de 2022). O preço pago em cada abastecimento não está no SIGA; está nos relatórios de transação das empresas de cartão, que só um pedido de acesso à informação traz.
- **Papel A4:** catálogo limpo e dispersão baixa; a caixa com 5 ou 10 resmas se reconhece pelo valor. Sobram 8 compras a 1,5–1,7 vezes a mediana do ano, de poucos milhares de reais no total.
- **Medicamento (comprimido e cápsula, 2022–2024, contra a mediana nacional do Banco de Preços em Saúde):** 1.424 compras casadas, R$ 15,1 milhões, 12,8% acima da mediana; 110 a 2 vezes ou mais, R$ 525 mil de excesso, concentrado no orlistate da Fundação Saúde (R$ 330 mil). O caso mais forte compara com o próprio Estado: a SES comprou espironolactona e pregabalina a menos da metade do que a Fundação Saúde pagou no mesmo ano. Serve de contexto na ficha, não de fator (genérico e marca, importação, compra pequena).

Nada vira fator nem vai para o site sem decisão do usuário.

**Atualização (09/12/2026):** a comparação de medicamento virou **contexto nas fichas do contrato e da empresa** (fora do score), carregada por `tools/doerj_preco_medicamento.py` (migração 059, classe `PrecoMedicamento`). Combustível e papel A4 continuam só como medição.
