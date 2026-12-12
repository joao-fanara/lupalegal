# Experimento dos 20 PDFs do TCE-RJ (RF-TCE-8)

Realizado em 12/12/2026. Ele decide o AD-TCE-7: onde vale investir no classificador, no recorte da busca textual ou no documento inteiro.

## Como foi feito

- **População**: os 161 documentos (todos VOTO) das 15 raízes da bateria, gravados em produção depois do P0. Na classificação pelo recorte (versão `2026-12-12`) são 11 pagamento, 13 débito, 3 citação, 2 autora e 132 menção.
- **Amostra**: estratificada, 4 documentos por grupo, sorteada com a semente 20261212. Os grupos são suspensão de pagamento (1–4), débito ou citação (5–8), possível decisão favorável ou recurso (9–12), várias empresas ou consórcio (13–16) e simples menção sorteada (17–20). São 19 processos distintos, porque os documentos 18 e 20 são do mesmo processo.
- **Acesso**: os 20 PDFs vieram da API pública de documentos do Tribunal. Todos tinham assinatura `%PDF` e `Content-Type` de PDF, entre 259 KB e 2,3 MB. Todos tinham texto extraível com `pdftotext`, sem OCR, entre 8 mil e 370 mil caracteres.
- **Medição automática**, por expressão regular no texto: número SEI, número de contrato, marcador de dispositivo, outros processos, CNPJ da raiz e CPFs.
- **Leitura cega**: cinco leitores automáticos (modelo Sonnet), com 4 documentos cada, intercalados para que nenhum leitor ficasse com um grupo inteiro. Eles receberam só o texto mascarado e a raiz do CNPJ, sem a classificação do recorte. Preencheram papel, dispositivo, medidas com resultado e destinatário, contrato ou SEI, referências anteriores e resumo.
- **Conferência pontual**: quatro achados que mudam a decisão foram conferidos no texto: o parcelamento de débito no documento 19, a solidariedade no 16, a retenção de R$ 157 mil no 20 e o dispositivo do 06, que trata só de prorrogação de prazo.

**Limites.** Cada documento teve um leitor automático só. Não houve conferência humana, nem um segundo leitor independente. A amostra é pequena e foi escolhida para ser difícil em três dos cinco grupos. Os números abaixo orientam a decisão, mas não são taxas de erro para publicar.

## Os PDFs trazem dado pessoal

Seis dos 20 textos traziam CPF completo, sem máscara. Três deles tinham 97 CPFs cada (a lista de responsáveis citados). Os textos foram mascarados com `mascarar_cpfs` do coletor antes da leitura, e a versão sem máscara foi apagada. Requisito para a fase 2: **texto de PDF nunca é gravado sem a máscara**, nem em arquivo temporário que sobreviva à execução.

## Matriz

Legenda:

- **Recorte** é a classificação atual.
- **PDF** é a medida sobre a empresa neste ato, com o resultado, pela leitura integral.
- **Muda?** diz se a leitura integral mudaria o que a tela mostra.

| # | Grupo | Natureza | Recorte | PDF | Papel | Muda? |
|---|---|---|---|---|---|---|
| 1 | pagamento | Representação | pagamento | pagamento, aplicação (tutela; também vedação de prorrogar e notificação) | destinatária | não |
| 2 | pagamento | Representação | pagamento | pagamento, manutenção (teto de pagamento mantido) | contratada | não |
| 3 | pagamento | Representação | pagamento | pagamento, **proposta** (voto propõe a suspensão) | destinatária | não (resultado ganha precisão) |
| 4 | pagamento | Representação | pagamento | pagamento, manutenção; mérito procedente | destinatária | não |
| 5 | débito | Tomada de contas | débito | citação e débito, proposta | destinatária | não |
| 6 | débito | Prorrogação de prazo | débito | **nenhuma nova**: a citação de 26/06/2024 só aparece transcrita | contratada | **sim**: falso positivo |
| 7 | débito | Prorrogação de prazo | débito | **nenhuma nova** (transcrição) | mencionada | **sim**: falso positivo |
| 8 | citação | Prorrogação de prazo | citação | **nenhuma nova** (transcrição; o requerente é outra empresa) | mencionada | **sim**: falso positivo |
| 9 | favorável | Representação | menção | nenhuma neste ato; ato anterior do órgão anulou contrato | mencionada | não |
| 10 | favorável | Prorrogação de prazo | menção | nenhuma | mencionada | não |
| 11 | favorável | Representação | menção | restituição de R$ 16 mi **pedida e não acolhida**; vedação de pagamento anterior relatada | destinatária | **sim**: falso negativo |
| 12 | favorável | Auditoria | menção | contratação direcionada; determinações ao município sobre os pagamentos à empresa; empresa comunicada | mencionada (foco) | **sim**: falso negativo |
| 13 | várias | Representação | menção | nenhuma; recomendação da PGE transcrita | mencionada | não |
| 14 | várias | Auditoria | menção | nenhuma; subcontratação irregular atribuída aos gestores | mencionada | não |
| 15 | várias | Prorrogação de prazo | débito | **nenhuma nova** (transcrição) | mencionada | **sim**: falso positivo |
| 16 | várias | Tomada de contas | menção | **citação e débito solidário do consórcio, proposta** | consorciada | **sim**: falso negativo |
| 17 | menção | Representação | menção | nenhuma nova; arquivamento, débito apurado em outro processo | contratada | não |
| 18 | menção | Representação | menção | **retenção de pagamento mantida**; desconto do valor pago a maior | contratada | **sim**: falso negativo |
| 19 | menção | Auditoria | menção | **débito solidário com parcelamento deferido** | destinatária | **sim**: falso negativo |
| 20 | menção | Representação | menção | **retenção de R$ 157 mil e crédito do Estado de R$ 3,49 mi** | contratada | **sim**: falso negativo |

## O que a matriz diz

**A leitura integral muda a classificação em 10 dos 20 documentos.**

- **Falsos positivos, 4 de 9 no recorte "com medida".** Os quatro são pedidos de prorrogação de prazo (6, 7, 8, 15) que transcrevem a citação de uma decisão anterior. O recorte vê "citação" e "débito", mas o ato só decide o prazo. Os cinco que sobram (1 a 5) estão certos quanto à medida.
- **Falsos negativos, 6 de 11 no recorte "menção".** Nos quatro documentos de menção sorteados sem viés (17 a 20), **três trazem medida sobre a empresa**: retenção de pagamento, débito, desconto. Como menção é 132 dos 161 documentos (82%), o recorte esconde boa parte das medidas. Não dá para estimar quantas com 4 documentos, mas a direção é clara.
- **O papel não sai do recorte.** Em 9 dos 20 documentos a empresa é contratada ou mencionada sem ser destinatária da decisão. O recorte de cerca de 1.300 caracteres não mostra isso.
- **Resultado.** O PDF separou proposta, aplicação, manutenção e pedido não acolhido em todos os casos com medida (3, 5, 11 e 16 são propostas ou pedidos). O recorte não chega a isso com confiança.

### Campos do RF-TCE-8

| Campo | Recorte | Expressão regular no PDF | Leitura do PDF |
|---|---|---|---|
| Acessível e extraível sem OCR | n/a | 20/20 | 20/20 |
| Dispositivo localizado | não | 15/20 (falha nos de prorrogação) | 20/20 |
| Número SEI | raro | 11/20 | presente quando existe; ausência declarada |
| Contrato ligado à empresa | raro | 12/20 | 19/20 (o 13 não tem contrato próprio) |
| Outros processos e decisões anteriores | não | 20/20 | 20/20 |
| Papel da empresa | não | não | 20/20 |
| Resultado (proposta, aplicação, manutenção…) | fraco | não | 20/20 |
| Valores ligados à empresa | parcial | só contagem | sim |

## Decisão AD-TCE-7

**O RF-TCE-5 (medida, resultado e papel) passa a ser implementado sobre o documento inteiro.** O classificador do recorte para de ser aperfeiçoado e vira triagem. Ele decide a ordem de download, não o que a tela afirma.

A única exceção é uma correção barata que vale já. A **natureza "Solicitação de prorrogação de prazo"**, que vem nos metadados da busca, explicou os quatro falsos positivos. Num documento dessa natureza, a medida que o recorte encontra vira menção ("medida citada em decisão anterior"). Isso fica no recorte, como triagem. O peso dela na população é grande: dos 27 documentos que o recorte marca com medida, **12 são prorrogação de prazo** (9 débitos e 3 citações). Ou seja, quase metade das medidas que a tela mostra hoje pode ser transcrição de decisão anterior. Os 4 desses 12 que estavam na amostra eram todos transcrição.

Consequências:

1. A fase 2 (coleta por documento, AD-TCE-5) deixa de ser um estudo e passa a ser a base da fase 1b. Ordem: baixar, extrair texto, mascarar CPF, localizar o dispositivo, ler medida, resultado e papel, gravar só os campos. O PDF e o texto completo são descartados.
2. **Volume**: os 161 vínculos da bateria são 144 GUIDs distintos (um documento serve a mais de uma raiz), e os 20 PDFs da amostra têm 0,76 MB em média. Para as 14.740 raízes elegíveis, o volume depende de quantos documentos cada raiz tem fora da bateria, e esse número ainda não foi medido. A bateria não serve para estimá-lo.
3. **Leitura do dispositivo**: a expressão regular achou o dispositivo em 15 de 20 documentos, e o leitor automático em 20. Antes de escolher entre regra e modelo de linguagem, falta medir a regra melhorada nos 20 documentos (por exemplo, com "DEFIRO", "INDEFIRO", "DECIDO" e "VOTO:" como âncoras). Se ela chegar a 20/20 com o resultado certo, fica a regra. Se não chegar, a decisão de usar um modelo, com custo, privacidade e reprodutibilidade, volta ao usuário.
4. Fora do score, como todo o módulo.

## Regra de dispositivo, medida nos mesmos 20 (12/12/2026)

**Localizar o dispositivo: 20 de 20.** A regra pega a **última** âncora do texto: `VOTO:`, `DECISÃO MONOCRÁTICA:`, `DECIDO`, `Ex positis`, `Diante/Ante/Em razão do exposto`, `Assim, por estar` ou um item `I – DEFIRO/INDEFIRO` no começo da linha. Como as transcrições de decisões anteriores vêm antes do dispositivo próprio, ficar com a última resolve os pedidos de prorrogação. Em todos os documentos, a posição cai no mesmo bloco que o leitor apontou. O dispositivo tem em média 4,6 mil caracteres (mediana de cerca de 2,4 mil; o maior tem 28 mil).

**Ler a medida sobre a empresa dentro do dispositivo, por regra: 13 de 20.** O método procura os itens do dispositivo (I, II, III…) que citam a raiz do CNPJ ou o nome da empresa (as palavras antes do primeiro CNPJ no texto) e aplica as palavras de cada medida. O gabarito é a coluna "PDF" da matriz, só com medidas deste ato. Os erros têm três causas:

- **A empresa não aparece pelo nome no item** (2, 18, 20). O item diz "a contratada" ou fala só do valor a reter.
- **O Tribunal usa outro termo**: "notificação" para a defesa (1), e um pedido de restituição não acolhido, que não é débito aplicado (11).
- **A medida está no item, mas é de outra parte** (3 e 16, citação ou pagamento a mais).

Ficaram de fora o resultado (proposta, aplicação, manutenção…) e o papel. A regra não tenta nenhum dos dois, e são justamente o que a leitura integral mais acrescenta.

**Conclusão.** Fica a regra para localizar o dispositivo, que é barata, reproduzível e acertou 20 de 20. Ler medida, resultado e papel dentro dele por regra não chega lá: acerta 13 de 20 só na medida e erra 4 dos 6 casos de medida escondida (11, 18 e 20 ficam sem a medida; no 16 a regra acrescenta um pagamento). A alternativa é um modelo de linguagem lendo **só o dispositivo**, com o texto já mascarado. São cerca de 1,2 mil tokens por documento, em média. Essa escolha envolve custo, privacidade (o texto vai para um serviço externo) e reprodutibilidade (fixar modelo e versão e guardar a resposta). **A decisão é do usuário.** Enquanto ela não sai, a regra do dispositivo pode entrar no coletor por documento, e medida, resultado e papel ficam `indeterminado`.

O gabarito também não é conferência humana: é a leitura automática, conferida por mim em quatro pontos.

## O que não foi feito

- Conferência humana dos 20. A validação contínua (RF-TCE-9) começa por estes documentos: 15 sorteados e 15 difíceis, segundo leitor independente.
- A medição de quantos documentos cada raiz tem fora da bateria.

Os PDFs, os textos e as respostas dos leitores ficaram numa pasta temporária fora do repositório. Nada disso entra no git.
