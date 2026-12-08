# A CGE-RJ: como trabalha, o que encontra, e onde o portal pode ajudar

Estudo de 26/11/2026, a pedido do usuário: "estudar nesses PDFs o modus operandi da CGE e de suas auditorias, assim como as
demandas que recebem, no sentido deste projeto poder ser uma ferramenta que os auxilie na busca de evidências de ilícitos".

**Fonte:** o acervo público do SISGED (https://cge.rj.gov.br/sisged/), coletado por `tools/cge_sisged.py`: inventário de 4.474
documentos e 578 arquivos baixados (relatórios de auditoria, ação coordenada de 2026, planos anuais, relatórios de atividades,
instruções normativas, ouvidoria, PAR e leniência). Arquivos, texto extraído, notas de leitura por bloco e planilhas de casos ficam
em `dados/cge/` (fora do git; `estudo/` tem as notas e os CSVs). A leitura foi por amostragem dirigida: o que não foi lido está
dito em cada seção. Nenhum nome de pessoa física foi registrado.

**Este portal não fala pela CGE.** O que está abaixo descreve documentos públicos dela; a proposta é do portal.

## 1. Como a CGE trabalha

**Quem.** A Auditoria Geral do Estado (AGE) é a área de auditoria. Encolheu: 124 servidores em 2012, 69 em 2019, 84 servidores e
21 estagiários em 2026, para 126 unidades auditáveis. O orçamento operacional de 2026 é de R$ 25,7 milhões, quase todo pessoal,
com cerca de R$ 19 mil para TI. Não há unidade formal de inteligência; já houve uma de qualidade do gasto (2019–2022). Os
relatórios de 2019 e 2023 declaram falta de pessoal e de TI, e controle interno setorial sem estrutura.

**O que escolhe auditar.** O plano anual (PLANAGE/PAA) seleciona por materialidade, risco e relevância, sem matriz de pesos
numéricos nos planos recentes. O de 2026 parte dos programas do PPA e reparte a capacidade por eixo (Saúde 22%, Educação 21%,
Infraestrutura 18%, Gestão 16%, Social 13%, Segurança 10%), reservando 30% para demandas extraordinárias (Governador, Controlador,
TCE, MP). Contas anuais (PCA) e contas do Governador ocupam parte grande.

**Como audita.** Ordem de serviço, matriz de planejamento, amostra por risco e materialidade, análise documental, inspeção,
recálculo de medição e comparação com tabelas de referência (EMOP). O achado vai para a Matriz de Achados (achado, análise e
evidência, risco, recomendação; IN 18/2012), o auditado tem 5 dias úteis para contestar, e o relatório final traz recomendações
com prazo, monitoradas como implementada, parcial, em implementação ou não implementada (IN 19/2012). Há também o controle
preventivo: a Nota de Identificação de Riscos, que, como diz a própria nota, "pode não caracterizar uma irregularidade em si".
A IN 57/2026 diz o mesmo do Alerta Preventivo do SIGA: não é prova isoladamente. **É a postura deste portal: indício, não culpa.**

**Bases que usa:** SEI, SIAFE-Rio, SIGA, SIGRH, PNCP, Painel de Preços, Compras.gov, CEIS, CNEP, SICAF, cadastros do TCU e do
TCE-RJ. Plataformas próprias: PSCI (Plataforma de Suporte aos Controles Internos, com alertas de sobrepreço; não pública),
SIAUDI-RJ, painéis de inteligência, ANIA.SEI (IA no SEI, parceria com o TCE-SP).

**Trilhas de auditoria** (cruzamento de dados) existem desde 2019: CEIS contra empenhos do SIAFE-Rio (R$ 39 milhões avaliados, com a
CGU), fracionamento, despesas de fim de mandato.

**Ação coordenada de 2026** (Decreto 50.254, de 14/04/2026): cada órgão auditou, pelo próprio controle interno, as contratações
diretas (inexigibilidade e dispensa, menos a por valor); a AGE revisou esse trabalho numa matriz de quatro questões (Q1 enquadramento
legal; Q2 idoneidade do fornecedor e preço; Q3 instrução e lastro orçamentário; Q4 execução e pagamento) e fez, ela mesma, 13
auditorias de conformidade em processos escolhidos por **alerta de sobrepreço da PSCI**, cada uma em 4 dias.

## 2. O que a CGE encontra

**Ação coordenada (67 relatórios, 502 linhas de processo).** Contagem mínima de relatórios por achado:

| Achado | Relatórios | Tipologia do catálogo | O portal enxerga? |
|---|---|---|---|
| Fiscalização, atesto e pagamento fracos (sem fiscal designado, atesto depois do pagamento) | ~31 | T19; pagamento antecipado é novo | Em parte: designação de fiscal é publicada no Diário |
| Declaração de conflito de interesses ausente | ~21 | T10 (preventivo) | Não (documento); o cruzamento sócio × servidor ele faz |
| Pesquisa ou justificativa de preço deficiente | ~19 | T17 | Não hoje; preço de itens do PNCP sim |
| Lastro orçamentário; consulta a cadastros de idoneidade fora de hora; parecer jurídico ausente | ~18 cada | T07 (idoneidade) | Idoneidade sim (sanção na data da assinatura); o resto não |
| Inviabilidade de competição ou exclusividade frágil | ~17 | T13 | Em parte: mesmo fornecedor por inexigibilidade em vários órgãos |
| Publicação no PNCP fora do prazo | ~16 | nova | **Sim**: `pncp_compra` tem a data de publicação |
| Emergência mal caracterizada | ~10 | T15 | Sim (`emergencial`, `emergencial_irregular`) |

Os casos de maior substância (sobrepreço, exclusividade forjada, mesmo evento com valores diferentes em órgãos diferentes, pagamento
antecipado) vieram quase todos das auditorias escolhidas pela PSCI.

**Outras auditorias (97 relatórios; 33 lidos).** A maioria é de gestão e controle (fiscalização frágil em ~14, planejamento em ~10,
instrução de pagamento em ~8). Indícios de ilícito aparecem em poucos: contratação sem contrato, medição acima do executado,
sobrepreço, licitante único, ME/EPP com contrato acima do teto do porte (R$ 69 milhões numa secretaria), sede não localizada,
sócios × servidores (só a Fundação Saúde fez, e recomendou que virasse rotina). Os 21 relatórios consolidados de 2019 são de
despesas de fim de mandato.

**Responsabilização de empresas (PAR).** Decreto estadual 46.366/2018 (alterado por 46.788/2019, 47.361/2020 e 50.051/2025). A
tabela pública de penalidades tem **13 empresas multadas, R$ 268 milhões**, a maior de R$ 201 milhões (2026). Os atos de instauração
no Diário citam só o processo SEI, sem empresa nem conduta. Três acordos de leniência (2021–2022, R$ 505 milhões somados), com
fatos sigilosos. Um PAR foi prorrogado 9 vezes em 5,5 anos.

**Demandas.** A rede de ouvidorias recebeu 82 mil manifestações em 2024, 9% denúncias, quase tudo serviço (Detran, diplomas). A
Ouvidoria da própria CGE recebe poucas dezenas de denúncias por ano, e os relatórios não as separam por licitação, contrato ou
fornecedor. O telefone anticorrupção recebe 1 a 2,5 mil ligações por ano, e **só 3% a 10% têm elementos suficientes para apuração**;
os critérios de triagem não são publicados.

## 3. O teste: o score do portal contra os casos da CGE

Feito em produção em 26/11/2026, depois das calibragens do mesmo dia.

**Processos apontados na ação coordenada.** De 509 processos com achado, 350 estão no SIGA e 238 têm contrato no score por contrato
(344 contratos). Risco médio ou alto: **6,4%** nesses contratos contra **4,3%** nos demais; pontos médios 13,8 contra 12,0. O
`contratacao_direta` aparece em 83% deles **por construção** (a ação só examinou contratações diretas), então nem esse ganho
pequeno é validação. Leitura honesta: **o score quase não enxerga o que a CGE encontra**, porque os achados dela são de instrução do
processo (preço, justificativa, fiscal, publicação, parecer) e o score olha sobretudo o perfil da empresa.

**Empresas multadas em PAR (13).** Quatro estão fora da fila de risco, embora tenham contratos no SIGA e condenação no CNEP. A
condenação em PAR entra só como `sancao_anterior` (10 pontos). Dos sinais que não vêm da própria sanção, só dois apareceram
(sócio em comum com outra contratada do órgão; empresa recém-aberta).

**A lacuna de cobertura que o teste revelou.** A fila de empresas só inclui quem tem contrato publicado e lido no Diário. Das 14.625
raízes de CNPJ do SIGA, 11.305 estão fora (R$ 38,7 bilhões de R$ 139 bilhões). **Das 479 contratadas do SIGA que constam no
CEIS/CNEP, 162 estão fora da fila.**

## 4. Onde o portal pode ajudar a CGE

Em ordem: o que mais ajuda, com o dado que o portal já tem.

1. **Cobrir o SIGA inteiro na fila de empresas.** Hoje 162 contratadas sancionadas e R$ 38,7 bilhões ficam de fora. Mesma regra de
   score; muda o universo. *Decisão do usuário* (a fila cresce muito: pede filtro por valor e conferência do topo).
2. **Condenação em PAR (Lei 12.846) como fator próprio.** É ato lesivo apurado, não histórico qualquer: hoje vale 10. *Decisão do
   usuário* (fator novo e peso).
3. **Contratação direta publicada no PNCP fora do prazo** (art. 94 da Lei 14.133: divulgação é condição de eficácia; ~16 relatórios
   da ação acusaram). O portal tem a data de publicação (`pncp_compra.publicacao`) e a data da contratação (SIGA). *Fator novo:
   decisão do usuário; prazo legal a conferir no texto do art. 94 antes de desenhar.*
4. **Contrato sem fiscal designado no Diário** (IN 44/2018; o achado mais comum, ~31 relatórios). O Diário publica as portarias de
   designação; falta casar portaria com contrato. *Precisa de estudo de extração antes de virar fator.*
5. **Mesmo fornecedor por inexigibilidade em vários órgãos, e o mesmo objeto com valores muito diferentes entre órgãos** (os dois
   padrões de maior substância da ação: notória especialização repetida e evento com preços diferentes). Dado do SIGA e do Diário.
6. **Ficha de triagem para denúncia** (telefone anticorrupção e ouvidoria): CNPJ, nome ou processo → contratos, sócios, sanções,
   vínculos, fatores com fundamento, em uma página para imprimir. O portal já tem quase tudo (ficha da empresa, busca por processo,
   fundamento dos fatores); falta empacotar e documentar o uso.
7. **Porte incompatível com o valor** (ME/EPP com contrato acima do teto: achado de auditoria e lacuna #4 de `lacunas.md`).
8. **Preço por item do PNCP** contra o histórico do próprio Estado (aproxima o que a PSCI faz; T17).

**Decisões do usuário em 27/11/2026** (os itens 1, 2, 3 e 6 já estavam feitos; o 7 já estava na ficha como contexto):
- **4. Fiscal designado:** estudo primeiro. Medir numa amostra quantos contratos têm portaria de designação localizável no Diário;
  se a cobertura for boa, vira **indicador do órgão** (designar fiscal é dever do órgão), fora do score das empresas.
- **5. Inexigibilidade repetida:** só a primeira parte (mesmo fornecedor por inexigibilidade em vários órgãos), como contexto na ficha
  e medida contra os casos da CGE. Preços divergentes entre órgãos ficam para depois do preço por item.
- **7. Porte e capital:** continuam como contexto, fora do score. Fator só depois de anualizar pelo prazo de vigência, excluir
  sociedades de profissionais e conferir o topo.
- **8. Preço por item:** **fazer completo**: itens de todas as compras do RJ no PNCP contra a mediana nacional do Compras.gov (CATMAT),
  como indicador de sobrepreço. O usuário escolheu isso sabendo do risco de redundância com a PSCI da CGE. Fator no score, peso e
  limiar continuam sendo decisão dele, com a medição na mão.

**O que o portal não substitui:** os autos do SEI (ETP, parecer, atestos, pesquisa de preços), o SIAFE-Rio (pagamento) e a PSCI.
Qualquer oferta à CGE deve dizer isso.

**Antes de oferecer à CGE:** a lista de casos (`dados/cge/estudo/*.csv`) serve de rótulo para medir cada fator novo (quantos dos
processos apontados ele pegaria, e com que custo de falso positivo), que é a validação local que a literatura recomenda.

## 5. Limites desta leitura

- 21 dos 22 relatórios consolidados escaneados, 4 da ação coordenada e o Manual de Auditoria de 2009 (escaneado) não foram lidos:
  falta OCR na máquina.
- As contagens de achados são mínimas (cabeçalhos legíveis); 502 linhas da ação vieram em parte de extração por regra, a conferir.
- Só 9 linhas da ação têm CNPJ; o casamento foi pelo número do processo SEI.
- As condutas dos 13 PARs não estão nos documentos públicos; para usá-las como rótulo é preciso pedir as decisões à CGE.
- Nada aqui foi confirmado com a CGE.
