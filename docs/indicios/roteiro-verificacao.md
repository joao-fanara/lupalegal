# Roteiro de verificação por fator (F3)

Data: 08/12/2026. Origem: os negativos difíceis, a ficha de revisão e o checklist do estudo
(`docs/indicios/estudo-licitacoes-rj.md`), reescritos para os fatores que o Lupa calcula de verdade.

Pedido do usuário: "Quero que ele seja útil em apontar evidências para quem vai fiscalizar e
poupar o tempo desses profissionais." Cada fator da ficha passa a responder três perguntas
práticas, e a pessoa não precisa adivinhar o próximo passo:

- **Explicação legítima provável:** a razão inocente mais comum para o sinal. Quem fiscaliza
  descarta ou confirma isso primeiro.
- **O que resolve:** o documento ou o dado que confirma ou afasta o sinal.
- **Onde:** onde está esse documento.

Os textos abaixo são a fonte. O código (`Empresas::ROTEIRO`) copia daqui, e um teste falha se
algum fator de `PESOS` ou de `PESOS_CONTRATO` ficar sem roteiro.

## Fatores da empresa

| Fator | Explicação legítima provável | O que resolve | Onde |
|---|---|---|---|
| `sancao_vigente` | A sanção pode ter sido suspensa por decisão judicial ou administrativa ainda não lançada no cadastro | Situação atual da sanção e, se houver, a decisão que a suspendeu; data de cada contratação diante da vigência | CEIS/CNEP (Portal da Transparência), SIGA (sanções) e o processo sancionador |
| `condenada_lei_12846` | A condenação pode ser de outro ente e de fato antigo, sem relação com o Estado; pode haver acordo de leniência | Decisão do PAR, data, ato lesivo (art. 5º) e se há acordo de leniência ou recurso | CNEP e o órgão que conduziu o PAR |
| `sancao_outro_ente` | Impedimento de prefeitura ou de outro estado, em regra, só vale para quem sancionou (Lei 14.133, art. 156, §§ 4º e 5º) | Abrangência da sanção e o motivo; se o motivo também se aplica a contratos do Estado | CEIS/CNEP e o processo do ente que sancionou |
| `sancao_anterior` | Sanção já cumprida; a empresa pode ter corrigido a conduta | Motivo da sanção antiga e se o mesmo problema se repete nos contratos atuais | CEIS/CNEP e SIGA |
| `socio_sancionado` | Homônimo, ou o sócio já saiu da gestão | Quadro de sócios na data do contrato e documento do sócio na sanção (CPF mascarado bate?) | Receita (QSA), CEIS/CNEP e a linha do tempo societária da ficha |
| `sucede_sancionada` | Troca regular de CNPJ (fusão, reorganização) sem intenção de escapar da sanção | Atos societários da nova empresa, data de abertura diante da sanção da antiga, sócios e endereço em comum | Junta Comercial, Receita e a ficha das duas empresas |
| `sucessao` | Reorganização societária ou mudança de nome comum no mercado (contexto, não soma pontos) | Atos societários e se a antiga deixou contratos ou obrigações pendentes | Junta Comercial e Receita |
| `servidor_mesmo` | Homônimo: nome igual não é a mesma pessoa | Confirmação de identidade (CPF completo, só em canal oficial) e vínculo funcional na data do contrato; Lei 14.133, art. 9º, § 1º | Recursos humanos do órgão (pedido oficial) e Diário (nomeação e exoneração) |
| `servidor` | Homônimo, ou servidor de órgão sem relação com o contrato | Mesma confirmação de identidade; órgão e cargo do servidor | Diário e recursos humanos do órgão |
| `ex_servidor` | Ex-servidor pode ser sócio de empresa (contexto, não soma pontos) | Data da exoneração diante da contratação; quarentena se for cargo de direção | Diário |
| `socio_mesmo_orgao` | Grupo econômico legítimo, em que cada empresa disputa de fato | Se as duas empresas disputaram o mesmo certame entre si; propostas e vencedores | Atas e propostas no processo (SEI) e no PNCP |
| `contato_mesmo_orgao` | Prédio comercial, coworking ou contador comum | Se o endereço é sala própria ou de escritório compartilhado; se as empresas disputaram juntas | Receita (estabelecimento) e o processo |
| `recem_aberta` | Empresa nova que nasceu de profissionais já experientes, ou MEI | Atestados de capacidade técnica apresentados na habilitação e quem os emitiu | Processo de contratação (SEI) |
| `situacao` | Erro cadastral ou regularização em andamento | Situação na data de cada contratação e certidões de regularidade apresentadas | Receita (comprovante com data) e o processo |
| `cnpj_divergente` | Erro de digitação do órgão na publicação (contexto, não soma pontos) | Contrato assinado com o CNPJ correto | Processo (SEI) e Diário |
| `valor_alto` / `valor_medio` | Materialidade: empresa grande, não indício (contexto, não soma pontos) | Serve para decidir a prioridade entre casos com os mesmos sinais | SIGA |
| `fracionamento` | Compras de itens realmente diferentes, demanda imprevisível, ou parcelamento justificado em estudo | Plano de contratações anual (PCA), estudo técnico preliminar e a justificativa de cada dispensa; se a soma anual do ramo foi conferida | Processo de cada dispensa (SEI), PCA do órgão e SIGA |
| `concentracao` | Mercado com poucos fornecedores, ou contrato único grande licitado com disputa | Quantas empresas disputaram; se foi licitação ou contratação direta | Atas, PNCP e SIGA |
| `escalada` | Primeira compra de teste seguida de contrato grande licitado | Modalidade do contrato grande e quantos concorrentes teve | Processo (SEI), PNCP |
| `heterogeneo` | Distribuidora ou empresa de serviços gerais com atuação ampla | CNAEs da empresa e atestados para cada área contratada | Receita (CNAE principal e secundários) e o processo |
| `dispensa_em_serie` | Serviço contínuo contratado por dispensa enquanto a licitação não termina, com justificativa no processo | Justificativa de cada dispensa, o andamento da licitação do serviço e por que não terminou; o mesmo objeto nas três | Processo de cada dispensa (SEI) e SIGA |

## Fatores do contrato

| Fator | Explicação legítima provável | O que resolve | Onde |
|---|---|---|---|
| `sancionada_na_assinatura` | Sanção suspensa por decisão judicial na data, ou cadastro atrasado | Certidão de sanções juntada no processo na data da assinatura e a decisão que suspendeu a sanção | Processo (SEI), CEIS/CNEP e SIGA |
| `empresa_alto` / `empresa_medio` | Os sinais são da empresa, não deste contrato (contexto, não soma pontos) | Abrir a ficha da empresa e ver se algum sinal dela toca este contrato | Ficha da empresa no painel |
| `emergencial_irregular` | Nova emergência, de outra causa (STF, ADI 6890), e não a mesma prorrogada | Justificativa de cada emergencial e se a causa é a mesma; prazo total | Processo de cada contratação (SEI) e Diário |
| `dispensa_em_serie` | Serviço contínuo contratado por dispensa enquanto a licitação não termina, com justificativa no processo | Justificativa de cada dispensa, o andamento da licitação do serviço e por que não terminou; o mesmo objeto nas três | Processo de cada dispensa (SEI) e SIGA |
| `emergencial` | Emergência real e documentada | Justificativa da emergência, o fato que a causou e o prazo | Processo (SEI) |
| `contratacao_direta` | Dispensa ou inexigibilidade prevista em lei para o caso | Inciso legal usado e a justificativa; pesquisa de preços | Processo (SEI) e PNCP |
| `aditivo_apos_fim` | Data lida do texto do Diário com erro, ou aditivo assinado antes e publicado depois | Data de assinatura do aditivo e a vigência anterior no processo | Processo (SEI) e Diário |
| `pago_acima` | Reajuste ou aditivo não publicado no Diário | Termos aditivos e apostilamentos no processo; notas de empenho | Processo (SEI) e SIAFE-Rio |
| `vigencia_longa` | Serviço continuado com prorrogação permitida pela lei do contrato | Regime do contrato (8.666 ou 14.133) e a justificativa de cada prorrogação | Processo (SEI) |
| `muitos_aditivos` | Contrato longo com reajustes anuais e repactuações | Objeto de cada aditivo: prazo, reajuste ou acréscimo de quantidade (acima de 25% exige justificativa) | Processo (SEI) e Diário |
| `prorrogacoes_curtas` | Contrato-ponte enquanto a nova licitação termina; retomada de contrato suspenso; obra atrasada por chuva ou desapropriação | Justificativa de cada prorrogação e o andamento da nova licitação ou seleção | Processo (SEI) e Diário |
| `rescindido` | Rescisão amigável ou por fim da necessidade (contexto, não soma pontos) | Motivo da rescisão e se houve penalidade | Diário e processo |
| `valor_alto` / `valor_medio` | Materialidade, não indício (contexto, não soma pontos) | Prioridade entre casos com os mesmos sinais | SIGA |
| `prazo_curto` | Pregão de bens com o prazo mínimo exato, ou republicação do edital | Data da publicação do edital, data da abertura e o tipo de objeto (bens, serviço comum, obra) | PNCP e o edital |

## Minutas (F3)

O painel gera três textos a partir da ficha. Todos começam com o aviso "Minuta para revisão
humana. Indício para verificação, não acusação.". O painel não envia nada.

1. **Pedido de informação (LAI):** processo e período, os fatos observados (fator e detalhe, com
   fonte e data) e o pedido do documento da coluna "O que resolve" de cada fator.
2. **Representação ao TCE-RJ:** fatos observados com fonte, as explicações legítimas ainda não
   afastadas (do roteiro), lacunas e o pedido de apuração. Lembra que o TCE-RJ fiscaliza o
   Estado. A capital, que o Lupa não cobre, é com o TCMRio.
3. **Notícia de fato ao MP-RJ:** mesmos fatos, com a ressalva de que só cabe com indício de crime
   ou improbidade, e de que autoridade com foro vai à PGJ.

Regras de dado pessoal: nenhuma minuta leva CPF, nem mascarado. Nome de pessoa física sai
como "Pessoa A", "Pessoa B", e a legenda fica só na ficha restrita. Empresa vai com razão
social e CNPJ.
