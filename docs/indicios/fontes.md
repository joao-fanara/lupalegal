# Bases de dados candidatas: o que foi conferido e o que vale a pena

Avaliação de 27/11/2026 de uma tabela de 12 bases sugeridas ao usuário (preços por item, execução financeira, servidores, capital e
CNAE, licitantes perdedores, RAIS, SIAPE, CNCIA, TCU, Mapa das OSCs, TSE, lista suja e embargos). Cada afirmação da tabela foi
conferida antes de virar trabalho. Notas completas da conferência: `fontes-rj.md` e `fontes-federais.md` na pasta de notas da sessão.

## Veredito por base

| Base | O que a tabela dizia | O que foi conferido | Veredito |
|---|---|---|---|
| **Capital social e porte (Receita, `Empresas*.zip`)** | Custo zero, já nos ZIPs locais | **Confirmado.** As 12.466 raízes não públicas do SIGA têm cadastro. Medido: 280 empresas declaradas ME ou EPP com mais de R$ 4,8 milhões contratados num único ano; 142 com contratação anual de 100 vezes ou mais o capital social (a maior: capital de R$ 2 mil, R$ 146 milhões num ano) | **Fazer primeiro**, como contexto da ficha; fator só com decisão e conferência (ver abaixo) |
| **CNAE (Receita, `Estabelecimentos*.zip`)** | Idem | Confirmado que o campo existe nos ZIPs locais; casamento CNAE × objeto não medido | Fazer junto, depois de uma tabela CNAE → categoria de objeto |
| **Preço por item (PNCP)** | Mediana nacional do item no PNCP | Itens e resultados **só por compra** (número de controle); a consulta nacional do PNCP não filtra por código de item. A mediana nacional existe no **Compras.gov, módulo de pesquisa de preço** (`1_consultarMaterial` por CATMAT, sem login, com preço unitário, fornecedor, UF e esfera) | Viável em duas pernas: itens das compras do RJ no PNCP + mediana nacional no Compras.gov. Custo médio; é o que a PSCI da CGE faz |
| **Execução financeira (SIAFE-Rio)** | CSV por credor no portal da transparência | **Não confirmado.** Só páginas de relatórios mensais acumulados; colunas, CNPJ, processo e data do pagamento não vistos; a Fazenda bloqueou o acesso por IP | Investigar à mão num navegador antes de qualquer desenho |
| **Servidores do RJ com 6 dígitos do CPF** | Elimina homônimos | **Não confirmado.** Não há base aberta unificada; a consulta de remuneração não mostrou CPF; os conjuntos do portal de dados abertos são contagens por órgão | Não depende do portal: pedir à CGE ou por LAI. Sem isso, `servidor_*` continua "nome igual" |
| **Licitantes perdedores (Compras.gov)** | Destrava proposta única e cartel | **Não cobre o Estado.** O Compras.gov só traz homologados e não achou UASG do Estado do RJ (que licita no SIGA); `/propostas` do PNCP dá 403 | Fonte certa é o próprio SIGA (atas e mapa de lances): investigar o portal de compras do RJ |
| **RAIS / CAGED** | Porte real em empregados | Microdados públicos indicados como **não identificados** por empresa (documentação não aberta) | Não serve para a ficha de uma empresa |
| **SIAPE (servidores federais)** | Sócio que é servidor federal | Download existe; o portal pede CAPTCHA, colunas e máscara do CPF não vistas | Baixar à mão uma vez para avaliar; menor prioridade |
| **TCU inabilitados** | Amplia sanções | API pública: 873 pessoas inabilitadas para cargo, **com CPF completo**; o endpoint de **inidôneos** não foi achado | Inabilitados é dado pessoal sensível e fora do foco (empresas); inidôneos: achar o endpoint antes |
| **CNJ CNCIA** | Proibições judiciais fora do CEIS | Só consulta individual; web service só para conveniados | Inviável em lote |
| Mapa das OSCs, TSE (bens e filiação), lista suja, embargos IBAMA | — | Não conferidos nesta rodada | Depois; TSE já é trabalho de outra sessão |

## Capital e porte: o que o número diz e o que não diz

O sinal casa com dois achados de auditoria: a ME/EPP com contrato acima do teto (R$ 69 milhões numa secretaria, relatório da AGE) e a
empresa sem capacidade econômica (TCU Ac. 1.691/2020, T05). Armadilhas vistas no topo da medição, que um fator teria de tratar:

- **Valor do SIGA não é faturamento anual.** Contrato plurianual, ata de registro de preços ou valor global estimado aparecem inteiros
  no ano da contratação (uma agência de turismo com R$ 830 milhões num ano é, quase certamente, isso).
- **O teto da EPP é de receita bruta anual** (LC 123), não de valor contratado; a empresa pode ter mudado de porte depois. O porte da
  Receita é declaratório.
- **Sociedades de profissionais** (advocacia, medicina) têm capital baixo por natureza.

Por isso a proposta é começar pela **ficha**: mostrar capital social, porte e a razão valor contratado/capital como contexto, sem
pontuar. Um fator exigiria valor anualizado pela vigência e exclusão de sociedades de profissionais, e passaria pela decisão do usuário
e pela conferência do topo da fila.

Na ficha (painel e área interna) desde 27/11/2026, como contexto, fora do score.

## Rodada 2 das propostas da CGE-RJ: medições de 27 e 28/11/2026

**Preço por item (proposta 8).** A premissa de casar os itens do RJ com a mediana nacional do Compras.gov por CATMAT **não se sustenta
com o PNCP**: numa amostra de 40 compras do Estado (130 itens), nenhum item tem `catalogoCodigoItem` (o SIGA não envia o código ao
PNCP) e só 58 têm valor estimado; o preço homologado sai um pedido por item (cerca de 40 mil pedidos para as 9.803 compras com contrato,
umas 45 horas no ritmo aceito pela API). Fonte melhor achada: o próprio SIGA publica `https://www.compras.rj.gov.br/siga/imagens/ITENS_CONTRATOS.CSV`
(84 MB, atualizado todo dia; listado no portal de dados abertos como `itens-contratos`, SEPLAG), com contratação, **código do item no
catálogo do SIGA**, descrição, quantidade e preço unitário original e aditivado. Não tem unidade de medida (o mesmo papel A4, código
11089, aparece de R$ 2,50 a R$ 16,00, o que pode ser resma contra folha) e o código não é CATMAT. Desenho viável: referência **interna**
(mesmo código do SIGA, mesma janela de tempo, preço muito acima da mediana do Estado), com a mediana nacional só depois de um mapa
SIGA → CATMAT que ainda não existe.

**Inexigibilidade repetida (proposta 5).** 580 fornecedores foram contratados por inexigibilidade em 2 ou mais unidades do SIGA (130 em
5 ou mais). O topo é rotina legítima (distribuidoras de luz e água, Correios, Imprensa Oficial, vale-transporte, cursos). Os quatro casos
da CGE aparecem todos, com 2 a 4 unidades: Empresa A (R$ 38,8 milhões), Empresa B (R$ 52,5 milhões), Empresa E (R$ 20,1 milhões), Canon
(R$ 7,2 milhões). Serve como **contexto na ficha**, não como fator.

**Fiscal designado (proposta 4).** Em 2025, 4.898 atos de designação de fiscalização de contrato no Diário, 91% com o processo SEI. Dos
9.525 contratos publicados em 2025 com processo, **37%** têm designação localizada pelo processo (Casa Civil 76%, PM 58%, Obras 58%,
UERJ 9%, Saúde 6%, Turismo 3%). **Teste contra a CGE:** nos 92 processos em que a ação coordenada apontou problema de fiscalização,
a designação aparece em 37%; nos outros 410 processos examinados, em 40%. O sinal **não discrimina** os casos com achado, então não
vira indicador: os achados de fiscalização da CGE (atesto, relatórios, pagamento) não se reduzem à existência da portaria. O percentual
por órgão mede, sobretudo, quem publica a designação no Diário.

**Preço por item, medição com o arquivo do SIGA (28/11/2026, autorizada pelo usuário).** `ITENS_CONTRATOS.CSV` (84 MB, 345.816 linhas)
casado com as contratações do SIGA: 263 mil itens válidos, 56 mil códigos do catálogo do SIGA. **Serviços não servem**: o código é genérico
e o "preço unitário" é o valor do contrato (limpeza predial, serviço médico-hospitalar, obra, locação). Restrito a **materiais** (elementos
3390.30 e 4490.52): 206 mil itens, 47 mil códigos, dos quais 9,4 mil com 5 ou mais compras; 55 mil observações em (código, ano) com 5 ou mais
compras. Preço contra a mediana do Estado no mesmo código e ano: 95% abaixo de 1,5 vez; 670 a 3 vezes ou mais. Tirando itens que são o
contrato inteiro (descrição "SERVICO", "(CONTRATOS)", "CONTRATACAO DE" ou quantidade 1): 556; tirando razões perto de potência de 10
(provável unidade trocada, ex.: luva a 95 vezes, caixa contra unidade): **499 observações em 288 processos (0,6% dos 44.973 processos com
material)**. Exemplos plausíveis: medicamentos a 3 a 4,6 vezes a mediana, com excesso estimado de R$ 1,5 a 3,6 milhões; compras da pandemia
(2020) aparecem no topo. **Validação contra a CGE: impossível**: só 28 processos da ação coordenada têm material, nenhum com sobrepreço; os
casos de sobrepreço da CGE (Empresa A, Empresa B, Empresa E) são serviços e eventos, que a referência por item não alcança. Mediana nacional: só
com um mapa código SIGA → CATMAT, que não existe.
