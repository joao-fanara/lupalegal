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
| modalidade | inexigibilidade em série, dispensa em série, emergência repetida na mesma unidade, emergencial irregular, fracionamento, proposta única, prazo curto |
| cadastro | fora do ramo principal, CNAE incompatível, empresa recém-aberta, situação irregular, capital baixo |
| rede | sócio em comum entre contratadas, sucessão, sócio com nome de servidor, sócio de sancionada, sanção |
| tempo | escalada (compra-teste e contrato maior), contratos em sequência no mesmo órgão |
| contradição | porte declarado contra valor contratado; valor ou quantidade diferentes entre Diário, SIGA e PNCP para o mesmo processo |

A tabela que liga cada fator e alerta a uma família está no código (`Leitura::FAMILIAS`), e um teste confere que todo fator e todo
alerta têm família.

### Calibragem de 17/12/2026 (`regras-fp-22`)

Calibragem de 17/12/2026 (`regras-fp-22`): consórcio ligado à consorciada por sociedade não é rede (o par sai dos fatores de vínculo e de concorrente ligado; a ficha segue mostrando); a categoria de ramo evento não inclui eventos climáticos, desassoreamento e drenagem; `preco_acima_mediana` ignora item de quantidade 1 (lote); `divergencia_siga_pncp` só ocorre quando nenhum valor do SIGA (soma dos itens, total do contrato) nem o extrato do Diário bate com o PNCP, e o texto cita os dois valores do SIGA. Explicação legítima acrescentada ao roteiro: o SIGA registrar o valor estimado e o PNCP o contratado, com o desconto da disputa.

Medido em produção depois da calibragem (17/12/2026), sem virar regra:

- **Vínculo só por contato.** Dos 36 padrões vigentes, 6 têm achado de rede só por endereço, telefone ou e-mail, sem sócio nem sociedade em comum. Sem esse achado, só 1 deixa de ser padrão vigente. A regra "contato sozinho não fecha padrão" mudaria pouco hoje; fica medida e não implementada.
- **Recuperação judicial.** A Receita traz "em recuperação judicial" na razão social de 137 raízes; 25 delas têm contrato no SIGA desde 2021 (312 contratos, R$ 1,63 bi), e uma só responde por 62% do valor. A razão social é foto atual, sem a data de entrada na recuperação; a data está nos atos do Diário (61 atos desde 2021 citam recuperação judicial). Contratar empresa em recuperação judicial é permitido quando ela comprova capacidade de cumprir o contrato, então o fato é contexto de execução, não indício: se entrar, entra como anotação na ficha, com a data tirada do Diário.

### Universo da leitura por empresa (estendido em 16/12/2026)

Avalia-se o fornecedor privado com contrato no SIGA desde 2019: sociedade empresária (2xxx), **fundação privada (3069) e associação
privada (3999)**. Ente público, estatal e serviço regulado ficam fora, e também o Sistema S (3077), o sindicato, o condomínio e a
organização religiosa. Para fundação e associação (3xxx):

- **Não valem** `capital_irrisorio` (capital zero é normal em entidade sem fins lucrativos), `porte_contratado` e `socio_perto_contrato`
  (o quadro de sócios da associação é a diretoria, que muda a cada mandato). Os três continuam só para 2xxx.
- `fora_do_ramo` e `heterogeneo` **não valem** quando o CNAE principal é da divisão 94 (organizações associativas: o CNAE não descreve
  a atividade) e valem quando o CNAE é específico (por exemplo, fundação com CNAE de rádio executando evento).
- Todos os outros sinais valem (recém-aberta, séries de modalidade, preço, rede, tempo, contradição).
- Nos achados de modalidade (inexigibilidade em série, dispensa em série, fracionamento) a explicação legítima ganha a alternativa
  "fundação de apoio contratada por dispensa para pesquisa, ensino ou desenvolvimento institucional (art. 75, XV, da Lei 14.133;
  art. 29, VII, da Lei 13.303), ou parceria com organização da sociedade civil (Lei 13.019) ou contrato de gestão com organização
  social", e o documento que decide passa a incluir estatuto, registro ou credenciamento como fundação de apoio, plano de trabalho e
  prestação de contas. O texto aparece só para 3xxx (`Leitura::ROTEIRO_SEM_FINS`).

O score de risco da empresa (`Empresas::PESOS`) e as listas do painel não mudaram. Cobertura dos fatores do score para 3xxx, conferida
no código de `Empresas::riscos` em 16/12/2026:

| Fator | Cobre 3xxx |
|---|---|
| sancao_vigente, condenada_lei_12846, sancao_outro_ente, sancao_anterior, socio_sancionado, sucede_sancionada, sucessao | sim |
| servidor_mesmo, servidor, ex_servidor, socio_mesmo_orgao, contato_mesmo_orgao | sim |
| concorrente_ligado_dono, concorrente_ligado_contato | sim |
| recem_aberta, situacao, cnpj_divergente | sim |
| fracionamento, concentracao, escalada, heterogeneo, dispensa_em_serie | sim (heterogeneo fica de fora na leitura quando o CNAE é da divisão 94) |
| valor_alto, valor_medio (contexto, peso 0) | sim |
| capital_irrisorio | **não** (o score só olha 2xxx; também não vale na leitura, ver acima) |

Limitações: (1) `capital_irrisorio` não cobre 3xxx, por escolha; (2) os reforços da inexigibilidade em série "capital abaixo de 5% do
maior contrato" e "ramo do contrato só em CNAE secundário" só existem para 2xxx; (3) a ficha de fora do ramo e as listas do painel
(`foraDoRamoLista`, `precosUnidadeLista`) seguem só com 2xxx: a leitura usa uma variante com cache próprio que inclui 3069 e 3999;
(4) fornecedor 3xxx que só aparece no Diário, sem contrato no SIGA desde 2019, não entra no universo; (5) o salto e o preço igual
comparam também com 3xxx, então a taxa de base desses dois sinais muda um pouco.

## 3. Graus

| Grau | Regra | O que o sistema faz |
|---|---|---|
| anotação | fato com raridade acima de 10% dos fornecedores, ou coincidência isolada de datas (por exemplo, sócio que entra perto de um contrato: 111 fornecedores, medido em 15/12/2026) | mostra na ficha, não conta para convergência |
| pista | achado com raridade de 10% ou menos | mostra na ficha e conta uma família |
| padrão | pistas de 3 ou mais famílias no mesmo fornecedor, dentro de 24 meses | entra na lista de casos, gera o pedido de documentos (minuta de LAI) e entra no relatório |
| apuração pública | tomada de contas, sindicância, decisão do TCE ou caso da imprensa ligado ao fornecedor | rótulo de fora; o sistema nunca gera este grau sozinho |

A data em que o fornecedor virou padrão fica registrada. É ela que mede a antecedência em relação à apuração.

**Padrão vigente x encerrado** (16/12/2026). `padrao_desde` é a primeira vez em que 3 famílias convergiram e não sai mais; `padrao_ate` é a última data em que ainda valiam 3 ou mais (`Leitura::padraoAte`), e fica vazio quando o padrão vale hoje. Vigente é o que tem 3 ou mais famílias valendo hoje pela mesma regra de `padraoDesde` (cada pista vale até 24 meses depois da última evidência); encerrado é o que convergiu no passado e já não vale. Quem convergiu, se encerrou e voltou a convergir é vigente. O grau continua `padrao` nos dois casos, para o teste retroativo e o relatório mensal; a distinção é `padrao_ate`. Medida em produção em 16/12/2026, depois da datação dos achados: dos 68 padrões, 38 têm 3 famílias valendo hoje e 30 convergiram no passado (por exemplo, a S3 Med em 2014, hoje sem nenhum achado na janela). Efeitos: a lista de alertas, a ficha, a fila de prioridade do TCE-RJ e o lote da IA tratam só o vigente como padrão (o encerrado fica para consulta); o relatório semanal conta como "viraram padrão" só os vigentes e traz os padrões que se encerraram na semana; o relatório mensal segue com todos; e, na leitura por órgão, o fornecedor em padrão conta se o intervalo [`padrao_desde`, `padrao_ate` ou hoje] cruza a janela de 24 meses da unidade. Migração 070.

**Achado datado pelo fato; sem data só vínculo estrutural** (16/12/2026). Cada achado vale de `desde` a `ate`, tirados do próprio fato, e
sai da conta 24 meses depois de `ate`. Sem isso, um fato antigo sem data valia "hoje" e fechava padrão com sinais de outra época
(medido em produção: Angel's, falida, com concentração de 2012; Construir Facilities e CNS, com dispensas de 2015 e 2016; Hydra, aberta em
2008; Engesan, com escalada de 2018 e 2019). De onde vem a data:

| Achado | desde | ate | Fonte da data |
|---|---|---|---|
| concentracao | 01/01 do ano citado | 31/12 do ano citado | ano da unidade (SIGA) |
| dispensa_em_serie | primeira dispensa da série | última dispensa | SIGA, `data_contratacao` |
| fracionamento | primeira dispensa do grupo | última | SIGA |
| escalada | contrato menor | contrato maior | SIGA |
| recem_aberta | abertura | primeira publicação ou contrato citado | Receita e Diário/SIGA |
| capital_irrisorio | data do maior contrato | a mesma | SIGA |
| heterogeneo | primeiro contrato contado | último contrato contado | SIGA e Diário (`data_pub`) |
| sancao_vigente, sancao_outro_ente, sancao_anterior, condenada_lei_12846 | início (ou publicação) da sanção | "hoje" enquanto vigente (conta enquanto durar); senão o fim, senão o início | CGU e SIGA |
| socio_sancionado | início (ou publicação) da sanção | fim da sanção, senão o início | CGU |
| situacao | `data_situacao` | "hoje" (vale enquanto durar) | Receita |
| fora_do_ramo, serie_inexigibilidade, preço, contradições | como já eram (contratos, despachos, extratos) | idem | SIGA, Diário, PNCP |
| emergencia_repetida | início da primeira rodada da janela de máximo | início da última rodada da janela (a mais recente, em empate) | SIGA, `data_contratacao` |

**Emergência repetida na mesma unidade** (`emergencia_repetida`, família modalidade, 17/12/2026). Base: contratos do SIGA válidos, de 01/01/2021 em diante, marcados
como emergenciais ou com "emergenc" no objeto, de fornecedor privado (natureza 2xxx). Par = (raiz, unidade). Rodada = contratos a até 30 dias do início da rodada;
a data a mais de 30 dias do início da rodada anterior abre outra. Mede-se o máximo de rodadas numa janela de 730 dias (do início da primeira ao início da última).
O corte é relativo à unidade: com 10 pares ou mais, `max(3, p90 + 1)`, em que p90 é o valor no índice `floor(0,9 * (n - 1))` dos máximos ordenados dos pares da unidade;
com menos de 10 pares, 3. Achado quando o máximo atinge o corte. Em produção deram 36 pares. A raiz com achado em mais de uma unidade tem um só (o da unidade com mais
rodadas) e o texto cita "Mais N unidade(s)". Explicação legítima: licitação regular atrasada ou deserta, ou emergências distintas. Documento que decide: o termo de
referência e a justificativa da emergência de cada rodada (Lei 14.133, art. 75, VIII: limite de um ano e vedação de recontratar a mesma empresa pelo mesmo inciso na mesma situação).

Ficam **sem data**, por serem vínculo estrutural sem data na fonte: `socio_mesmo_orgao`, `contato_mesmo_orgao`, `concorrente_ligado_dono`,
`concorrente_ligado_contato`, `servidor_mesmo`, `servidor`, `ex_servidor` (foto atual da Receita e do Diário de pessoal), `sucessao` e
`sucede_sancionada` (sem data do evento), `cnpj_divergente` (a data da publicação não é carregada) e os de materialidade (`valor_alto`,
`valor_medio`, contexto que não conta família). Esses valem hoje e a ficha avisa que a data é a da primeira observação. O código
guarda a data em `Empresas::riscos` (chave `datas` de cada item, que não entra no score) e `Leitura::montar` a leva ao achado.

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
sindicato, condomínio e organização religiosa continuam fora. A leitura por empresa não mudou nesse momento (ver a seção 2). Remedida: 72 unidades, só a SERGB em
padrão. FAPERJ e PESAGRO voltam a pista (contratação direta e finalidade): a parte paga a fornecedor em padrão caiu para 36% e 30%,
abaixo do corte de 53%. **Assimetria resolvida em 16/12/2026:** fundação e associação entravam no denominador do sinal
"fornecedores", mas nunca no numerador, porque a leitura por empresa não as avaliava. Por decisão do usuário, a leitura por empresa
passou a avaliá-las (seção 2, "Universo da leitura por empresa"), com as limitações ali listadas: agora podem ficar em padrão e
entrar no numerador. A leitura por órgão não mudou; a medida dos cortes e das unidades em padrão será refeita na próxima execução.

O que muda para o órgão: as explicações legítimas são de natureza diferente (unidade pequena com um único serviço essencial;
órgão-meio que compra para outros, como centrais de compra; programa de governo com fornecedor único por lei) e o documento que
decide é do órgão (plano anual de contratações, regimento e finalidade legal, ato que delega a compra). A IA redatora e a
contraditora (seção 5) valem igual, com os achados do órgão e os casos dos fornecedores dele.

## 9. Leitura por evento (17/12/2026)

Terceiro recorte, para o que nem a empresa nem o órgão enxergam: várias unidades comprando o mesmo evento, de montadoras que se sucedem, a preço
que muda de uma edição para outra. O evento é uma entrada de catálogo confirmada por pessoa (`app/dados/eventos.json`); a edição é o ano da
contratação; cinco sinais (compra dispersa, modalidade, preço, fornecedores, exclusividade) com o corte dos 10% só quando o catálogo tem 30
edições ou mais (antes, tudo é anotação); padrão = pistas de 3 ou mais famílias na mesma edição. Especificação e medidas em
[leitura-por-evento.md](leitura-por-evento.md); requisitos RF-EVT-1 a RF-EVT-8 e AD-EVT-1 em REQUIREMENTS.md e ARCHITECTURE.md.
