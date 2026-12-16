# Método de leitura de casos

Versão 1, 15/12/2026. Este documento é a especificação de um processo que roda sozinho, não uma recomendação. Cada regra tem um
executor no código (coluna "Quem executa"), deixa registro e aparece no relatório periódico. Regra que não tem executor não vale.

Princípio: **assertivo no fato, humilde na conclusão.** O sistema afirma o que está nas fontes e o quanto aquilo é raro; não afirma
irregularidade. A pergunta que ele responde é "que documento pedir, e por quê".

Origem: o caso Empresa A (`casos/empresa_a.md`). O banco tinha os dados para avisar em 09/12/2025; o site não avisou porque os fatos estavam
soltos, sem medida de raridade e sem regra que juntasse sinais de naturezas diferentes.

## 1. A unidade é o achado

Um achado tem quatro partes. Achado sem as quatro não é publicado (teste automático).

| Parte | O que é | Exemplo (Empresa A) |
|---|---|---|
| Fato | o que a fonte diz, com números, data e link para a fonte | SEGOV, item de catálogo 73478, 2.158 vagas a R$ 9.265,32 em 27/02/2026; o mesmo item a R$ 2.115,00 em 09/12/2025 |
| Raridade | taxa de base medida no acervo, recalculada a cada execução: "N de M fornecedores (X%)" | salto de 2 vezes ou mais no mesmo item: N de M fornecedores |
| Explicações legítimas e documento que decide | do `Empresas::ROTEIRO` (fatores) ou do roteiro dos alertas | curso diferente, carga horária maior; resolve o Termo de Referência do processo SEI-420001/001851/2026 |
| Família | a natureza do sinal, para medir convergência | preço |

## 2. Famílias

Sinais da mesma família não se somam: dois sinais de preço continuam sendo um indício de preço. A convergência é contada em famílias.

| Família | Sinais (fatores do score e alertas de contexto) |
|---|---|
| preço | salto de preço por unidade, preço igual entre fornecedores, acima da mediana do Estado, preço de medicamento |
| modalidade | inexigibilidade em série, dispensa em série, emergencial irregular, fracionamento, proposta única, prazo curto |
| cadastro | fora do ramo principal, CNAE incompatível, empresa recém-aberta, situação irregular, capital baixo |
| rede | sócio em comum entre contratadas, sucessão, sócio com nome de servidor, sócio de sancionada, sanção |
| tempo | escalada (compra-teste e contrato maior), contratos em sequência no mesmo órgão |
| contradição | porte declarado contra valor contratado; valor ou quantidade diferentes entre Diário, SIGA e PNCP para o mesmo processo |

A tabela que liga cada fator e alerta a uma família está no código (`Leitura::FAMILIAS`), e um teste confere que todo fator e todo
alerta têm família.

## 3. Graus

| Grau | Regra | O que o sistema faz |
|---|---|---|
| anotação | fato com raridade acima de 10% dos fornecedores, ou coincidência isolada de datas (por exemplo, sócio que entra perto de um contrato: 111 fornecedores, medido em 15/12/2026) | mostra na ficha, não conta para convergência |
| pista | achado com raridade de 10% ou menos | mostra na ficha e conta uma família |
| padrão | pistas de 3 ou mais famílias no mesmo fornecedor, dentro de 24 meses | entra na lista de casos, gera o pedido de documentos (minuta de LAI) e entra no relatório |
| apuração pública | tomada de contas, sindicância, decisão do TCE ou caso da imprensa ligado ao fornecedor | rótulo de fora; o sistema nunca gera este grau sozinho |

A data em que o fornecedor virou padrão fica registrada. É ela que mede a antecedência em relação à apuração.

Vocabulário: o sistema não escreve "fraude", "superfaturamento", "direcionamento", "desvio", "propina", "conluio" nem "esquema"
afirmando um fato. Escreve "acima de", "raro", "igual a", "não encontrado". Um teste varre os textos gerados.

## 4. Validação prospectiva

O retroativo (`casos/empresa_a.md`) serve de teste de sanidade; não mede acerto, porque as regras foram desenhadas olhando os casos. A
medida honesta é para a frente.

- Toda execução grava, por fornecedor e achado, a primeira e a última vez em que ele apareceu, com a versão das regras (hash do código
  de leitura e do catálogo).
- Toda execução liga os fornecedores às apurações públicas que já estão no banco (tomadas de contas, sindicâncias, Parte IB do TCE)
  e aos casos da imprensa registrados em `casos/`.
- O relatório mensal mede:
  - quantos padrões viraram apuração e com quantos dias de antecedência;
  - quantas apurações não tinham padrão antes (o que o método não viu);
  - quantos padrões foram marcados como falso positivo no painel;
  - como as taxas de base variam de um mês para outro.

## 5. Onde a IA entra

A IA tem quatro papéis, cada um com uma trava automática. Nenhum deles decide grau, soma ponto ou afirma irregularidade. Tudo o que
vem da IA é marcado na tela como "gerado por IA, conferido automaticamente" e guarda o modelo e a versão do prompt.

| Papel | O que faz | Trava automática | Quando |
|---|---|---|---|
| Leitora | extrai um campo de texto livre (quantidade, preço, justificativa) onde a regra de texto se absteve | a resposta cita o trecho; trecho que não existe literalmente no texto é descartado; conjunto rotulado de 20 casos com 18 acertos como mínimo antes de ligar (como AD-TCE-8) | lote, no cron, só nos registros em que a regra se absteve |
| Redatora | escreve o resumo do caso que virou padrão, só a partir dos achados | cada frase cita o achado de onde veio; frase sem citação, com número que não está nos achados ou com palavra proibida é descartada; se sobrar menos da metade, o resumo não é publicado | lote semanal, só para padrões novos ou alterados |
| Contraditora | para cada padrão, propõe explicações legítimas além do roteiro e o documento que as decidiria | entra como sugestão separada, nunca substitui o roteiro; mesma checagem de vocabulário | junto com a redatora |
| Comparadora | agrupa objetos parecidos com nomes diferentes (o mesmo curso vendido com outro título) | só agrupa; o grupo é revisado por amostra no relatório | fase 2 |

O portal continua sem chamar IA na hora da consulta: as chamadas rodam no cron, em lote, com teto de chamadas por execução e a chave
em arquivo fora do git (como a leitura do TCE). Sai para o modelo só o que está nos achados, com pessoas físicas pseudonimizadas.

## 6. Execução e relatórios

| Quando | O que roda | O que sai |
|---|---|---|
| diário, depois das coletas | recalcula os achados e as taxas de base; grava o histórico; liga as apurações | tabela de histórico atualizada |
| semanal (segunda-feira) | IA redatora e contraditora nos padrões novos ou alterados | relatório semanal: padrões novos, padrões que mudaram de família, achados novos dos padrões antigos |
| mensal (dia 1) | métricas da seção 4 | relatório mensal de acerto e antecedência |

Os relatórios ficam no painel (área restrita), um por período, com histórico, e em JSON para conferência. A execução que falha não
apaga o relatório anterior e aparece como falha no relatório seguinte.

## 7. O que este método não faz

- Não lê os autos do SEI, a execução do contrato nem pagamentos: esses dados não são públicos em lote. O padrão gera o pedido de LAI
  que os obtém.
- Não substitui a pessoa que confere: o relatório é a fila de leitura dela.
- Não aprende sozinho a partir de quatro casos: as regras são escritas, medidas e versionadas; o que muda o método é a medida
  prospectiva da seção 4.

## 8. Leitura por órgão (especificada em 15/12/2026)

A leitura por empresa não vê o que só aparece no conjunto de um órgão: uma unidade que concentra o gasto em poucos fornecedores,
compra quase tudo sem licitação, paga sobretudo a fornecedores já em padrão e compra o que não é da sua finalidade. O caso da
Secretaria Extraordinária de Representação do Governo em Brasília (SERGB, `casos/sergb.md`) é o exemplo: cada fornecedor isolado
explica uma parte; o órgão explica o resto.

A unidade é a unidade do SIGA (sigla antes do " - "). Universo: unidades com R$ 10 milhões ou mais em contratos com fornecedor
privado na janela. Janela: 24 meses móveis até a data do cálculo. Mesmo princípio da empresa: fato, raridade entre as unidades,
explicação legítima e documento que decide, família; padrão = pistas de 3 ou mais famílias.

| Família | Sinal | Pista quando |
|---|---|---|
| concentração | parte do valor dos 4 maiores fornecedores | entre os 10% de unidades mais altas |
| modalidade | parte do valor em dispensa e inexigibilidade; série de inexigibilidade com o mesmo fornecedor (3 ou mais em 365 dias) | entre os 10% mais altos em qualquer dos dois |
| fornecedores | parte do valor paga a fornecedores com grau padrão na leitura por empresa | entre os 10% mais altos |
| finalidade | categoria de objeto atípica: a parte da categoria no gasto da unidade é 10 vezes ou mais a parte dela no Estado, e soma 20% ou mais do gasto da unidade | sempre pista (a raridade é medida e mostrada) |

Medida de 15/12/2026, desde 2021 (85 unidades no universo; cortes dos 10% mais altos: concentração 83%, contratação direta 59%,
fornecedores em padrão 58%, curso e capacitação 20%): só duas unidades têm 3 ou mais famílias, a SERGB (94%, 85%, 84% e 90% de
curso e capacitação) e o Departamento de Recursos Minerais (DRM), ambas com as quatro. SEGOV e SETRAB, os órgãos da Empresa A, ficam no
meio: a SEGOV só é alta em curso (20%) e em fornecedores em padrão (38%). A janela de 24 meses e a categoria atípica geral (em vez do
"curso" usado na medida) podem mudar esse resultado: a primeira execução mede de novo e o número entra no relatório.

Primeira execução (16/12/2026, 24 meses): com fornecedor de natureza empresa (2xxx), 68 unidades e três em padrão (SERGB, FAPERJ e
PESAGRO-RIO). Decisão do mesmo dia: o fornecedor privado do órgão inclui fundação privada (3069) e associação privada (3999), que
recebiam R$ 2,8 bilhões nos 24 meses e escondiam parte das compras de eventos (`casos/faperj-pesagro.md`). Sistema S (3077),
sindicato, condomínio e organização religiosa continuam fora. A leitura por empresa não muda. Remedida: 72 unidades, só a SERGB em
padrão. FAPERJ e PESAGRO voltam a pista (contratação direta e finalidade): a parte paga a fornecedor em padrão caiu para 36% e 30%,
abaixo do corte de 53%. **Assimetria conhecida:** fundação e associação entram no denominador do sinal "fornecedores", mas nunca
no numerador, porque a leitura por empresa não as avalia. Estendê-la a elas é uma decisão em aberto.

O que muda para o órgão: as explicações legítimas são de natureza diferente (unidade pequena com um único serviço essencial;
órgão-meio que compra para outros, como centrais de compra; programa de governo com fornecedor único por lei) e o documento que
decide é do órgão (plano anual de contratações, regimento e finalidade legal, ato que delega a compra). A IA redatora e a
contraditora (seção 5) valem igual, com os achados do órgão e os casos dos fornecedores dele.
