# Registro de falsos positivos

Pedido do usuário em 25/11/2026: "registrar todos os falsos positivos para termos um olhar especial sobre eles e evitar ao
máximo que cometamos injustiça".

Os alertas, vínculos e scores do portal apontam **indícios para verificação**, nunca culpa. Cada falso positivo é uma acusação
injusta em potencial contra uma empresa ou uma pessoa. Este registro guarda cada um que já foi encontrado: o que o portal
acusava, por que era falso, a regra que mudou e a prova que impede a volta.

## Duas camadas

- **Este registro** guarda os erros de **regra**: o portal acusava muitos casos do mesmo jeito errado, e a regra mudou.
- **O registro por caso**, na área interna (`/interno/?p=falsos-positivos`, migração 044, tabela `risco_revisao`, no ar desde
  25/11/2026), guarda o que cada analista marcou: o fator de uma empresa ou de um contrato que, naquele caso, não se sustenta. O
  fator deixa de contar no score daquele alvo, fica riscado com motivo, autor e data, e pode ser desfeito; nada é apagado.
- **Quando um fator acumula 3 ou mais marcações ativas**, o painel o destaca como "regra a revisar": é a hora de estudar os casos
  e, se o erro for de regra, trazê-lo para cá e corrigir a regra.

## Regras de uso

1. **Antes de mudar peso, fator, limite ou regra de casamento** (CNPJ, sócio, vínculo, sanção, score), leia este registro e
   confira que a mudança não reabre nenhum caso.
2. **Todo fator novo passa pela conferência do topo da fila em produção** antes de ser dado por pronto. Foi essa conferência que
   achou quase todos os casos abaixo.
3. **Todo falso positivo encontrado entra aqui** no mesmo dia, com a prova que o protege. Sem prova, ele fica na lista de lacunas.
4. Se a correção não é possível agora, o caso entra em **Abertos**, com o efeito que ainda tem.
5. Não escreva aqui nome de pessoa física nem CPF. Empresa pode ser citada: o caso é sobre a regra, não sobre ela.

## Corrigidos

| # | Data | Onde | O que o portal acusava | Por que era falso | Regra adotada | Prova |
|---|---|---|---|---|---|---|
| 1 | 24/11/2026 | CNPJ do contrato (Diário) | 79 empresas com o CNPJ da Fundação Santa Cabrini | O primeiro CNPJ do campo PARTES era o do contratante, não o da contratada | O CNPJ é o que vem depois do nome da empresa, numa janela de 200 caracteres | `test_doerj_contratacoes.py`: `test_cnpj_e_o_que_vem_depois_do_nome_da_empresa`, `test_so_o_contratante_tem_cnpj_a_empresa_fica_sem` |
| 2 | 24/11/2026 | CNPJ pela razão social (Receita) | Lixo de leitura "LTDA" ligado a uma empresa chamada LTDA | Nome sem palavra distintiva casava com qualquer razão social | Nome sem palavra distintiva de 2 letras ou mais não é buscado; o registro em produção foi apagado | `test_receita_razao.py`: `test_lixo_da_leitura_nao_casa_com_empresa_chamada_ltda` |
| 3 | 25/11/2026 | CNPJ publicado no Diário | Empresas juntadas ao CNPJ de outra (o próprio CNPJ da PM; Hospinova e Avante; Strella e Verona) | O órgão publicou o CNPJ errado | Migração 039: CNPJ do texto que na Receita é de outro titular vai para `cnpj_divergente`; a empresa fica pelo nome e as duas fichas avisam | `provar_contratacoes.php`: "empresa com CNPJ divergente fica pelo nome e avisa" |
| 4 | 25/11/2026 | Conferência do CNPJ divergente (SIGA e Receita) | CNPJ "errado" quando o nome era abreviação, sigla ou a mesma marca (DBV, Sindicato, IBS FIRE) | A conferência de nome era rígida demais | `nome_confere`: aceita mesma marca, abreviação por prefixo e iniciais; ignora palavras genéricas (Construtora Alfa ≠ Construtora Beta) | `test_doerj_siga.py`: `test_casos_reais`, `test_mesma_marca_e_troca_de_nome_nao_erro`, `test_mesmo_fornecedor_aceita_grafia_e_recusa_concorrente` |
| 5 | 25/11/2026 | Score por empresa: "mesmos donos" | Telefônica, Claro, Localiza e Oi pontuavam por sucessão e dono em comum | O vínculo era diretor ou conselheiro em comum, não dono | `donoNasDuas`: só pessoa física com qualificação de dono nas duas; administrador em comum e sociedade entre contratadas são vínculo fraco e não disparam sucessão | `provar_contratacoes.php`: "dono nas duas empresas, não diretor" |
| 6 | 25/11/2026 | Score por empresa: consórcios | Consórcios subiam por recém-abertos e "sucessores" | Consórcio nasce para o contrato e tem as consorciadas como sócias | Natureza 2151 (Consórcio de Sociedades) ou nome começado por "Consórcio": sem recém-aberta, sucessão e sucessão de sancionada. **Até 26/11/2026 a regra nunca funcionou**: a expressão do nome tinha um caractere inválido no lugar de `` e não casava; corrigida com a natureza jurídica (migração 047) | `provar_contratacoes.php`: natureza 2151 sem "Consórcio" no nome, nome sem natureza, empresa comum mantém o fator |
| 7 | 25/11/2026 | Sanções federais (CEIS/CNEP) | 317 contratadas com "sanção vigente"; risco alto de 14 para 50 | Quase tudo era impedimento ou suspensão de prefeitura ou de outro estado, que pela Lei 14.133 (art. 156, §§ 4º e 5º) só vale para quem sancionou | `alcancaEstado`: só inidoneidade, abrangência em todas as esferas ou o próprio Estado do RJ contam como vigente (30); o resto é "sanção de outro ente" (15) | `provar_contratacoes.php`: "alcance: inidoneidade e todas as esferas alcançam; impedimento municipal não", "score: impedimento municipal conta como outro ente" |
| 8 | 25/11/2026 | Score por contrato: sanção na assinatura | MMW pontuava num contrato de 2020 por suspensão da PCERJ de 2004 | A sanção não tinha data final no SIGA, mas já tinha decorrido | Sanção do SIGA sem data final só conta se o status for "Vigente" | `provar_contratacoes.php`: "conferência: aditivo 3 dias depois, pago acima com aditivo e suspensão antiga sem fim não pontuam" |
| 9 | 25/11/2026 | Score por contrato: aditivo depois do fim | Aditivos assinados 1 a 3 dias depois do fim dominavam o fator | A data de fim é lida do texto e é imprecisa | Tolerância de 30 dias, com ou sem data de assinatura | Mesma prova do #8 |
| 10 | 25/11/2026 | Score por contrato: pago acima do valor | Qualybem: R$ 11 milhões pagos num contrato de R$ 174 mil | O contrato teve 5 aditivos: com prorrogações, pagar acima do valor original é o normal | Só conta sem aditivo publicado no Diário | Mesma prova do #8 |
| 11 | 25/11/2026 | Score por empresa: escalada | Biohosp: R$ 4.776 e R$ 1,2 milhão "começou pequena e cresceu" | As duas contratações eram do mesmo dia, itens do mesmo processo | A contratação maior tem de ser de data posterior | `provar_contratacoes.php`: "escalada: 10 meses pontua; ..." (caso do mesmo dia) |
| 12 | 25/11/2026 | Score por empresa: fornecedor heterogêneo | Terceirização classificada como "obras"; "recursos humanos" como "capacitação" | Radical casava no meio da palavra ("obra" em "mão de obra", "curso" em "recurso") | Radical só no início de palavra; "mão de obra" ignorado | `provar_contratacoes.php`: "categoria: radical no início de palavra e sem mão de obra" |
| 13 | 26/11/2026 | Score por empresa: situação irregular na Receita | Empresa baixada, inapta, suspensa ou nula pontuava sempre | A baixa depois do último ato com o Estado é o fim normal da empresa, não indício (a regra da Rosie/Serenata de Amor, MIT, só marca situação anterior ao gasto) | Só pontua se a `data_situacao` é até a data de referência: a mais recente entre a última publicação no Diário, a última contratação no SIGA e o menor entre hoje e o maior fim no SIGA. Sem data da situação continua pontuando e o detalhe avisa; o detalhe traz a data de referência | `provar_contratacoes.php`: "calibragem 1: ..." (situacaoConta, referenciaSituacao, baixa antes e depois do último ato, contratação no SIGA depois da baixa, contrato vigente, sem data) |
| 14 | 26/11/2026 | Score por contrato: vigência longa | Contrato da Lei 14.133 com mais de 60 meses | A 14.133 admite vigência decenal (arts. 106 e 107); os 60 meses são da 8.666 (art. 57, II) e da 13.303 (art. 71, conferido de memória) | Limite por regime: 60 meses (8.666 e 13.303) ou 120 (14.133). Regime do SIGA casado; sem ele, presumido pela primeira publicação (antes de 2024-01-01, 8.666). O detalhe diz o regime e de onde veio | `provar_contratacoes.php`: "calibragem 2: ..." (regimeContrato, limiteVigenciaMeses, 8.666 e 14.133, regime do SIGA contra o presumido, 120 meses exatos) |
| 15 | 26/11/2026 | Score por contrato: emergencial (fator novo `emergencial_irregular`, 25) | Todo emergencial pontuava 15, inclusive o lícito (impreciso, não falso). **O primeiro desenho do fator novo, no ar em 26/11/2026, acusou 54 "recontratações"**, quase todas da Fundação Saúde comprando itens diferentes (insulina, fio de sutura, lâmina de dermátomo) do mesmo distribuidor em emergenciais separados; a categoria de objeto "saúde" casava tudo. Corrigido no mesmo dia pela ADI 6890. Conferência do topo em produção feita em 26/11/2026: 57 para 8 marcações com a ADI 6890 e um ajuste (elos a 90 dias ou mais, para compras paralelas, e ente público fora do fator) | A contratação emergencial é lícita; o que a lei veda é recontratar a mesma empresa e passar do prazo (Lei 14.133, art. 75, VIII; 8.666, art. 24, IV; TCU Ac. 1.156/2020-1ª Câmara) | Fator novo, violação objetiva: recontratado pela MESMA situação emergencial (encadeamento de emergenciais da mesma raiz, unidade e objeto, Jaccard >= 0,5 das palavras distintivas, processos diferentes, até 36 meses antes, fora do mesmo dia) com prazo total acima de 12 meses + 30 dias (14.133) ou 180 + 30 dias (8.666 e 13.303); ou vigência própria acima desses prazos. STF, ADI 6890 (06/09/2024, rel. Zanin): pode contratar a mesma empresa em outra emergência. Entra no grupo do `emergencial` e da contratação direta, primeiro da lista (só o mais grave conta). Passou pela conferência do topo da fila só depois da publicação: **conferência em produção: feita, ver o resultado acima** | `provar_contratacoes.php`: "calibragem 3: ..." (itens diferentes do mesmo distribuidor não pontuam, mesmo objeto com 14 meses no total pontua, encadeamento de três, outra unidade, mesmo dia, mais de 36 meses, objeto vazio, mesmo processo, limites de prazo por regime, `mesmoObjeto`, vigência do Diário sem datas no SIGA, grupo) |
| 16 | 26/11/2026 | Score por empresa: fornecedor heterogêneo | Fornecedor com 8 contratos em 5 áreas | O Cardinal (OCP, R048) só calcula o indicador a partir de 20 processos; com 8 contratos, variedade de objeto é normal | Mínimo de 20 contratos (o resto fica: 5 áreas ou mais, nenhuma com 70% ou mais) | `provar_contratacoes.php`: "heterogêneo (calibragem 4, mínimo 20): ..." (19 e 20 contratos, 8 em 5 áreas) e "calibragem 4: detalheHeterogeneo" |
| 17 | 26/11/2026 | Score por empresa: sócio sancionado | Qualquer sócio pessoa física no CEIS ou CNEP pontuava | A Lei 14.133, art. 160, estende a sanção a administradores e sócios com poderes de administração, não a sócio sem gestão | Só pontua com qualificação de poder de administração na Receita (administrador, diretor, presidente, titular, empresário ou gerente); procurador, sócio simples e qualificação nula não contam; o detalhe traz a qualificação | `provar_contratacoes.php`: "calibragem 5: ..." (qualificacaoAdministra e o score com administrador, diretor, procurador, sócio simples e nulo) |
| 18 | 26/11/2026 | Score por empresa: recém-aberta | Farma-Rápida "aberta em 07/02/2017; primeira contratação no SIGA em 12/12/2011" (e casos parecidos no Diário) | A diferença negativa (abertura depois do primeiro ato) passava como "menos de 12 meses"; achado na conferência do topo da fila depois da cobertura do SIGA (A8) | Só pontua abertura de 0 a 12 meses ANTES da primeira publicação ou contratação (`regras-fp-7`). Na prova, a ALFA (aberta em 2023, contrato de 2019) passou de risco alto para médio | `provar_contratacoes.php`: "recém-aberta: abertura depois da primeira contratação não conta" |
| 19 | 26/11/2026 | Score por empresa: condenação pela Lei Anticorrupção (fator novo `condenada_lei_12846`, 25) | Condenação pela Lei 12.846 (PAR) contava só como sanção anterior, 10 pontos, e a empresa multada ficava baixa na fila (4 das 13 multadas pela CGE-RJ estavam fora da fila antes da cobertura do SIGA) | Não era falso positivo e sim subestimação: o CNEP é, por definição, o cadastro das sanções da Lei 12.846 (arts. 5º, 6º e 22), ato lesivo apurado em processo administrativo, e não expira | Fator novo (criado por decisão do usuário em 26/11/2026; peso de 25 proposto pela sessão no mesmo dia e aprovado pelo usuário em 27/11/2026): registro de pessoa jurídica no CNEP, de qualquer categoria, vale 25, sem depender de vigência; entra no grupo das sanções (vigente 30, condenada 25, outro ente 15, anterior 10; só a mais grave conta). O detalhe traz a mais recente, com categoria, data, órgão, artigo e "e mais N". `regras-fp-8`. **Conferência em produção feita em 26/11/2026: 38 empresas; as 11 multadas pela CGE-RJ que estão na fila passaram de baixo (15 a 20) para médio ou alto; topo conferido (fraude a licitação, art. 5º, IV; suborno, art. 5º, I)** | `provar_contratacoes.php`: "Lei 12.846: ..." (só CNEP antigo = 25 e não 10; inidoneidade vigente no CEIS com multa no CNEP = 30; só CEIS antigo = 10; detalhe; peso e grupo) |
| 20 | 07/12/2026 | CNPJ publicado no Diário, dia sem SIGA | O CNPJ de outro titular voltava a identificar a contratação depois da carga do dia | A recarga regrava o CNPJ escrito no texto e só a conferência do SIGA o devolvia a `cnpj_divergente`; se o download do SIGA falhava, o coletor saía antes da conferência (relatório de auditoria de 07/12/2026) | `reconferir_sem_siga`: sem SIGA novo, a conferência roda com os titulares já guardados (COL-31) | `test_doerj_siga.py`: `test_falha_do_download_ainda_reconfere_o_cnpj_do_texto` |
| 21 | 07/12/2026 | CNPJ pelo SIGA | Nome do Diário continuava ligado ao CNPJ escolhido numa rodada anterior | A gravação só tocava os vencedores da rodada; quando o SIGA novo deixava o nome ambíguo, o vínculo 'siga' antigo ficava e o score o aceitava (mesmo relatório) | `obsoletos`: nome que segue sem CNPJ e não venceu nesta rodada perde o vínculo 'siga'; 'manual' fica (COL-32) | `test_doerj_siga.py`: `test_vinculo_siga_antigo_sai_quando_o_nome_fica_ambiguo` |
| 22 | 07/12/2026 | Revisão: dúvida e falso positivo simultâneos | Fator descartado como falso positivo voltava a somar pontos | Conferir e gravar eram dois passos; dois pedidos ao mesmo tempo gravavam as duas marcações, e a leitura ficava com a de id maior, a dúvida (mesmo relatório) | Trava do banco por alvo, chave e fator (REV-10); se houver as duas, vale o falso positivo (REV-11) | `provar_contratacoes.php`: "revisões: com falso positivo e dúvida ativos, vale o falso positivo" e "com a trava tomada por outra conexão, a gravação recusa sem gravar nada" |
| 23 | 07/12/2026 | Prazos: aditivo que prorrogou | Contrato "vencendo em até 30 dias" já prorrogado por aditivo publicado | O filtro de fim valia por instrumento, antes do agrupamento: o aditivo com fim depois da janela ficava de fora e o contrato agrupava com o fim antigo (mesmo relatório) | Histórico inteiro dos processos que entraram; contrato cuja vigência saiu da janela sai da tela (PRZ-11, PRZ-12) | `provar_prazos.php`: "aditivo que prorroga para fora da janela: o contrato não aparece vencendo" |
| 24 | 07/12/2026 | Prazos: data inconsistente | Contrato com fim antes do início contava como "vencendo em até 30 dias" | A contagem de inconsistências não tirava o item das faixas, embora o manual dissesse que a inconsistência impede o alerta (mesmo relatório) | Inconsistente conta no total e em inconsistentes, fora das faixas e das listas por janela (PRZ-13) | `provar_prazos.php`: "data inconsistente: conta só como inconsistência, não em até 30 dias" |
| 25 | 12/12/2026 | Ficha da empresa: medida do TCE-RJ (fora do score) | Na coleta das 15 empresas da bateria, 9 dos 36 votos com medida eram "débito" sem ser da empresa: integrante do consórcio citado (Metropolitana, Ipê), "considerando" sobre sobrepreço de outra compra (Carioca, Avante), proibição de contratar lida como débito (Fundação São Francisco) e 2 votos da Disk Med Pádua | A medida era lida na janela inteira de ~600 caracteres em volta do CNPJ, que trazia as outras partes; e "citação" casava dentro de "licitação" | `janela_da_empresa`: para trás até o CNPJ de outra parte, para frente até o próximo CNPJ ou o fim da frase; palavras com `\b`; débito também por "Responsável N:" logo antes do CNPJ e por lista de devedores solidários que fecha em "o montante" no mesmo item. Medido nos 161 votos: só 9 débito → menção, nenhum rótulo novo. Ficam: a Disk Med (arrolada como "IV.3- EMPRESA" sem "Responsável") perde 2 débitos verdadeiros; proibição de contratar não tem rótulo próprio (sai como menção) | `test_doerj_tcerj.py`: `test_medida_so_na_janela_da_empresa` |

## Proteções desde o desenho (não chegaram a errar em produção)

- **Votos do TCE-RJ** (11/12/2026): o voto só entra se a raiz do CNPJ aparece, escrita como CNPJ, no próprio trecho (nada de casamento solto
  por nome); a empresa que é **autora** do pedido (representação, recurso) é classificada como "autora" antes de qualquer medida, e nunca
  aparece como alvo; só VOTO e ACÓRDÃO, CPF mascarado; fora do score; o rótulo é dito automático ("confira no PDF"), com o aviso de que
  cautelar não é condenação e citação não é culpa. Prova: `tests/test_doerj_tcerj.py` e os testes "TCE-RJ" de `tests/provar_painel_http.php`.
- **Homônimos:** sócio com nome igual ao de servidor é "nome igual", nunca "é o servidor"; a área interna mostra quantos CPFs
  diferentes têm esse nome. Prova: "servidora sócia de empresa que contrata com o mesmo órgão, com aviso de homônimo".
- **CNPJ aproximado** (achado por nome parecido) fica fora do score. Prova: "CNPJ aproximado aparece com a origem marcada".
- **Mesmo nome com CNPJ no texto do Diário** (26/11/2026): o nome que aparece com CNPJ escrito numa publicação e sem CNPJ em outra
  recebe esse CNPJ como `confirmada`, só se todas as linhas com CNPJ têm a mesma raiz (dois homônimos exatos com CNPJ diferente
  ficam de fora, como ambíguos) e nunca sobre `manual` ou `siga`. Risco que continua: um homônimo sem CNPJ escrito herdar o CNPJ
  do outro; a revisão é pela ficha da empresa. Prova: `test_doerj_confirmar_cnpj.py` (`MesmoNomeTest`) e `provar_confirmar_cnpj.py`.
- **Doações eleitorais (TSE), 26/11/2026, fora do score:** o doador só casa com sócio por nome **e** os 6 dígitos centrais do
  CPF (só pelo nome, 18 a 39 homônimos por eleição seriam acusados); par (nome, 6 dígitos) com 2 CPFs completos no TSE é
  descartado; só quem já era sócio na data conta; o indício D exige parlamentar eleito e contrato iniciado no mandato, e não vale
  para governador, vice, suplente, ente público nem consórcio; o B avisa "mesmo sobrenome: pode ser família". Prova:
  `test_tse_doacoes.py` e `provar_contratacoes.php` (D e B). Conferência em produção: 2 D plausíveis, nenhum erro de regra.
- **Indício A das doações (doação a eleito seguida de contrato no mandato), 26/11/2026, fora do score, só área restrita:** só conta
  doação de sócio que já era sócio (`sim`) ou da própria empresa a candidato **eleito**; governador e vice valem contra qualquer órgão
  do Executivo, parlamentar só contra a pasta que chefiou (`pasta_titular`, casamento pelo nome completo normalizado, período =
  primeira a última capa em que é titular); o contrato conta só se **for o primeiro da empresa com o órgão depois da doação** (quem
  sempre contratou não é acusado) **ou** contratação direta no SIGA (dispensa, inexigibilidade ou emergencial); ente público e consórcio
  não recebem; doação não prova favorecimento e o texto diz "a verificar". Falsos positivos conhecidos, não resolvidos: homônimo do
  titular da pasta (nome completo igual); período unido com lacunas (titular que saiu e voltou); doação pequena por convicção.
  Prova: `provar_contratacoes.php` (limites do mandato, anterior com o órgão, direta, pasta, não eleito, ente público, modo público).
- **Maioria dos processos no SIGA** (terceira passada, aprovada pelo usuário em 26/11/2026): o nome sem CNPJ recebe, como
  `confirmada`, o CNPJ do SIGA cuja raiz aparece em pelo menos 3 dos processos do nome e em mais da metade deles, sendo única
  no topo (empate não confirma). É forte porque o mesmo fornecedor no SIGA na maioria dos processos da empresa dificilmente é
  coincidência. Risco que fica: empresa que sempre contrata em consórcio ou com o mesmo parceiro no mesmo processo (o parceiro
  pode ter mais processos); mitigado pela exigência de maioria e pelo empate barrado; revisão pela ficha da empresa, onde as
  pistas aparecem. Nunca sobre `manual` ou `siga`. Prova: `test_doerj_confirmar_cnpj.py` (`MaioriaSigaTest`) e `provar_confirmar_cnpj.py`.
- **Linha do tempo societária** (26/11/2026, migração 050, fora do score): a saída de sócio é inferida por comparação de edições
  mensais da Receita, que não publica data de saída. Proteções: raiz que some inteira de uma edição não gera saída; saída e entrada
  com o mesmo CPF mascarado na mesma transição é correção de grafia; com uma edição só, nenhuma saída. A data de saída é um
  intervalo (entre a última edição em que apareceu e a seguinte), nunca um dia. As "coincidências de datas" (sócio que entra até 180
  dias antes do **primeiro** contrato, abertura ou reativação até 365 dias antes do primeiro contrato, troca de sócio até 180 dias
  depois de sanção) só aparecem no painel e na área interna, com aviso, e não pontuam. Riscos que continuam: a data de entrada é a
  registrada na Receita, que pode atrasar meses em relação à junta comercial; troca de diretor em empresa grande é rotina. Ente
  público não recebe coincidência. Prova: `test_receita_linha_tempo.py` e as verificações de `coincidenciasTempo` em PHP.
- **Atraso de publicação:** aditivo sem data de assinatura só conta 30 dias depois do fim.
- **Dispensa - Especial e emergencial** não contam como fracionamento ("Pequenas Compras" conta, como dispensa por valor; corrigido
  neste registro em 27/11/2026, que dizia o contrário do código); inexigibilidade fica fora da
  concentração (concessionárias de luz e água). Provas: "fracionamento: não pontua ...", "concentração: ...".
- **Sucessão** exige que a antiga pare e a nova comece; convivência ou só telefone em comum não bastam. Provas: "sem sucessão
  quando as duas convivem", "sem sucessão só por telefone", "sem sucessão quando a nova some antes da antiga".

## Abertos (o efeito ainda existe)

| # | Desde | Onde | Efeito | Correção possível |
|---|---|---|---|---|
| ~~A1~~ | 25/11/2026 | Fornecedor heterogêneo (e outros fatores de empresa) | ~~Ente público contratado por outro órgão pontua (a UERJ aparece)~~ **Corrigido em 26/11/2026:** natureza 1xxx fora da fila (52 entes em produção) | — |
| ~~A2~~ | 25/11/2026 | Fracionamento | ~~Limite de compras usado também para obras~~ **Corrigido em 26/11/2026 (commit `a85b594`):** objeto de obra (categoriaObjeto) usa o limite de obras (art. 75, I; art. 24, I da 8.666) e obra e compra não se somam. Em produção: 160 → 159 empresas | Prova: "A2" em `provar_contratacoes.php` |
| ~~A3~~ | 25/11/2026 | Score por contrato | ~~Aditivo sem número vira contrato separado~~ **Corrigido em 26/11/2026 (commit `a1de1c4`), só no score:** aditivo/apostila/termo sem número junta ao contrato numerado do mesmo processo e mesma empresa (só se houver um); 637 juntados em produção | Prova: "A3" em `provar_contratacoes.php` |
| ~~A4~~ | 25/11/2026 | Consórcios (corrigido em 26/11/2026, ver #6) | A regra é pelo nome: consórcio cujo nome não começa por "Consórcio" escapa | Natureza jurídica da Receita: 2151 (Consórcio de Sociedades), 1210 e 1228 (consórcios públicos), já gravada em produção em 26/11/2026 (migração 047). Atenção: 2160 é "Grupo de Sociedades", não consórcio (conferido no Naturezas.zip) |
| ~~A6~~ | 26/11/2026 | Prazo curto (R003, PNCP) | ~~Casamento só pelo processo~~ **Corrigido em 26/11/2026 (commit `e93a540`):** exige objeto da mesma área (categoriaObjeto) ou, com objeto genérico, valor homologado entre 0,5 e 2 vezes o do contrato no SIGA. Em produção: 147 → 108 contratos. Fica mais preciso e menos sensível (falso negativo possível quando a classificação do objeto erra) | Prova: "A6" em `provar_contratacoes.php` |
| A7 | 26/11/2026 | Prazo curto (R003, PNCP) | Regra conservadora: só marca menos de 8 dias úteis (mínimo para bens, menor preço). Serviço comum exige 10 e obra/serviço especial mais: prazos de 8 a 24 dias nesses casos não são pegos (falso negativo, não falso positivo) | Classificar bens/serviços pelos itens da compra no PNCP |
| A8 | 26/11/2026 | Cobertura: a fila de empresas só incluía quem tinha contrato lido no Diário (162 sancionadas fora) | 11.305 das 14.625 raízes do SIGA (R$ 38,7 bilhões), entre elas 162 contratadas com CEIS/CNEP, não eram avaliadas | **Feito em 26/11/2026 (marca `regras-fp-6`):** as raízes do SIGA com CNPJ de 14 dígitos e linha válida entram na fila com `origem` = `siga` (etiqueta "só no SIGA"); pesos, fatores e limiares não mudaram. Sem órgão canônico (só a unidade do SIGA, exibida); sem vínculo, servidor e `cnpj_divergente`, que dependem do Diário; recém-aberta e situação usam a primeira e a última contratação no SIGA. **Falta:** a Receita dessas raízes (sem ela a natureza é nula, e ente público do SIGA ainda pode aparecer na fila até o reprocessamento; sem abertura, situação e sócios não há `recem_aberta`, `situacao` nem sócio sancionado): `tools/doerj_vinculos.py --exportar` agora inclui o SIGA e a próxima exportação da Receita deve cobri-las |
| A5 | 24/11/2026 | Todos os scores | Pesos escolhidos pelo portal, não calibrados com casos já apurados | Calibração com casos reais da corregedoria |

## Dúvida e consulta à IA

Desde 25/11/2026 (migração 045): o analista pode marcar um fator como **em dúvida**. Dúvida não absolve: o fator continua contando
até o analista decidir (falso positivo ou manter, sempre com motivo). Para ajudar, a página "Preparar consulta à IA" monta um pacote
de evidência sem nome de pessoa e sem CPF ("Pessoa A", "Pessoa B"; a legenda fica só na tela), e o parecer colado de volta fica no
caso com a ferramenta e a data. **A IA ajuda, não decide.** O portal não chama nenhum serviço de IA.

Limites conhecidos da pseudonimização (o analista confere o texto antes de enviar):
- troca o nome completo (2 palavras ou mais) de sócios das empresas do caso e das ligadas por vínculo; nome abreviado ou parcial
  ("Maria Silva" para "Maria Aparecida Silva") escapa;
- pessoa que não é sócia e aparece só em texto livre (objeto do contrato, título de instrumento, motivo do analista) escapa;
- desde 07/12/2026 (relatório de auditoria), os casos parecidos de outros alvos vão só com a decisão e a data: o motivo, texto livre
  de outro caso, ficou fora do pacote;
- empresa individual e MEI têm o nome da pessoa na razão social, que vai como está (empresas não são pseudonimizadas).
Conferido em produção em 25/11/2026: 40 pacotes com fatores de sócio, nenhum nome de sócio pessoa física nem CPF no texto.

## Mapa do painel (26/11/2026)

O mapa não cria fator nem peso; o risco é de leitura errada: a capital não é lida do texto ("Rio de Janeiro" confunde com o
Estado), então contratos executados na capital caem em "sem local"; sobrenome ou homenagem sem título antes (Resende, Mendes,
Valença) pode virar município; endereço de contabilidade ou coworking junta empresas sem relação na camada de redes; o objeto
chega cortado em 200 caracteres. A tela trata tudo como contexto e diz o que o padrão não prova.

## Lacunas de prova

- Nenhuma conhecida (a do #6 foi fechada em 26/11/2026).
