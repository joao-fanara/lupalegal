# Fatores do score contra a literatura: respaldo, calibragem e lacunas

Pesquisa de 26/11/2026. Compara cada fator de `app/Empresas.php` (`PESOS`, `PESOS_CONTRATO`, `coincidenciasTempo`) com o
[catálogo](catalogo.yml). Nada aqui mudou o score; o que pede decisão está na seção final e no [README](README.md).

Graus: **lei**, **jurisprudência**, **auditoria**, **estudo**, **opinião** (ver README). "Validação" é a força da prova empírica
de que o sinal acerta fraude, não a força da norma.

## Três achados que valem para o score inteiro

1. **Quase nenhum indicador tem validação contra casos apurados.** Os índices mais citados (Fazekas, FMI, OCP) são validados
   contra proposta única e parcela do vencedor, o que é circular. O único estudo lido com rótulo de caso investigado
   (Decarolis e Giorgiantonio, Itália, 2022) achou que os sinais mais fiscalizados, como prazo curto e urgência, **não**
   predizem, e alguns até apontam no sentido contrário. Consequência: os pesos do portal são critério próprio (lacuna A5 de
   `falsos-positivos.md`), e a literatura não oferece pesos prontos para copiar.
2. **O sinal está na combinação.** TCU (Ac. 1.798/2024: indícios convergentes provam conluio, cada um sozinho não), o sistema
   de apoio à decisão do MPF (Velasco et al., 2021) e a OCP dizem o mesmo. Uma soma de pontos deixa que vários fatores fracos
   da mesma família (tamanho, dado ruim) façam o papel de evidência convergente.
3. **Fatores com base em lei são os mais assertivos.** Quando a regra é uma vedação legal (sanção que alcança o Estado,
   emergencial recontratado, acréscimo acima de 25%, vigência acima do máximo), o apontamento é verificável e explicável.
   Os fatores estatísticos (concentração, heterogêneo, escalada) apontam onde olhar, não o que houve.

## Fator a fator

| Fator (peso) | Tipologia | O que o sustenta | A calibragem tem respaldo? | O que falta |
|---|---|---|---|---|
| `fracionamento` (20) | T01 | Lei 14.133, art. 75, §1º; TCU Ac. 3.412/2013; OCP R055 | **Sim no essencial.** Exercício e unidade gestora estão na lei. "3 ou mais" é critério do portal (a lei não fixa número). | A lei soma por **objeto da mesma natureza, de qualquer fornecedor**; o portal soma por fornecedor (R055). Isso é certo para pontuar a empresa, mas deixa de fora o fracionamento do órgão entre fornecedores diferentes: indicador do órgão, para o mapa, não da empresa. Classificar natureza pelo CATMAT/CATSER do PNCP. |
| `concentracao` (10) | T02 | OCP R040/R050; Fazekas (parcela do vencedor, validação média por lucro) | **Parcial.** A OCP sugere 40% ou cerca de Tukey; o portal usa 50% com mínimos de volume (mais conservador). | Concentração por categoria de objeto (R050), não pelo total da unidade. |
| `escalada` (10) | T03 | OCP R052 (opinião) | **Sem base empírica.** A OCP dá 30% como exemplo; o portal exige 20 vezes e R$ 1 milhão (muito mais conservador, defensável). | Nada urgente. |
| `heterogeneo` (8) | T04 | OCP R048; Cardinal R048 | **Mínimo abaixo da referência.** O Cardinal só calcula entre fornecedores com **20 ou mais** processos e usa a cerca de Tukey; o portal marca a partir de 8 contratos e 5 áreas. Validação fraca. **Aplicado em 26/11/2026:** mínimo de 20 contratos (a cerca de Tukey e o CNAE seguem como melhoria). | Medir a distribuição no RJ e adotar Tukey; ou CNAE da Receita contra o objeto. |
| `recem_aberta` (12) | T05 | TCU Ac. 1.691/2020 (recém-criada **combinada** com sem empregados, endereço do grupo, atestado); Lei 12.846, art. 5º, IV, e | **Sem base para o corte de 12 meses.** Não se achou estudo que valide a idade da empresa como preditor isolado. | Os sinais que o TCU combinou: capital social e porte contra o valor contratado, CNAE contra o objeto (estão no dump da Receita, não carregados). |
| `situacao` (15) | T06 | Rosie/Serenata (regra transponível); habilitação fiscal | **Não.** O portal marca qualquer situação não ativa, inclusive baixa **depois** do último contrato, que é o fim normal da empresa. A Rosie só marca quando a data da situação é anterior à do gasto. **Aplicado em 26/11/2026:** só pontua se a situação começou até a última publicação, a última contratação no SIGA ou o fim do contrato vigente. | Pagamento por pagamento (o portal compara com o último ato, não com cada pagamento). |
| `sancao_vigente` (30) | T07 | Lei 14.133, art. 14, III, e art. 156, §§4º e 5º | **Sim.** Alcance corrigido em 25/11 (#7). | Liminares que suspendem sanção não aparecem no CEIS. |
| `sancao_outro_ente` (15) | T07 | Lei 14.133, art. 156, §4º (impedimento só no ente que sancionou) | **Parcial.** Não impede contratar com o RJ; é histórico, como `sancao_anterior`. Peso maior que o de sanção encerrada sem fundamento distinto. | Decidir se o peso fica. |
| `sancao_anterior` (10) | T07 | Punição prévia como atributo preditivo (Michiles Jr., UnB: AUC 0,86, rótulo CEIS) | **Parcial.** Há estudo, mas o rótulo é a própria sanção (circular). | — |
| `socio_sancionado` (20) | T08 | Lei 14.133, art. 160 (sanção estendida a administradores e sócios com poder de administração) | **Parcial.** A lei alcança sócio **com poder de administração**; o portal marcava qualquer sócio PF sancionado. **Aplicado em 26/11/2026:** só administrador, diretor, presidente, titular, empresário ou gerente. | — |
| `sucede_sancionada` (30) | T08 | Lei 14.133, art. 14, §1º e art. 160; Lei 12.846, art. 14 | **Sim.** É a tipologia com melhor base legal entre as de vínculo. | — |
| `sucessao` (15) | T09 | Nenhuma referência específica | **Não.** Sem sanção a burlar, sucessão é reorganização até prova em contrário. | Decidir se fica no score ou vira contexto. |
| `servidor_mesmo` (25) | T10 | Lei 14.133, art. 9º, §1º, e art. 14, IV; TCU Ac. 1.511/2022 e 7.428/2019 | **Sim na norma, fraco no dado.** O casamento é só por nome. | CPF parcial do servidor (não público). O TCU (busca, não conferido) afasta a vedação quando o servidor é cotista sem função no contrato: a qualificação do sócio ajuda. |
| `servidor` (12) | T10 | Moralidade; a vedação legal é do **mesmo** órgão | **Parcial.** Fora do órgão contratante não há vedação geral. | — |
| `ex_servidor` (6) | T10 | Nenhuma vedação geral na lei | **Não.** | Decidir se fica. |
| `socio_mesmo_orgao` (15) | T11 | Lei 14.133, art. 14, V; TCU Ac. 754/2015 e 1.798/2024 | **Aproximação fraca.** A tipologia exige vínculo entre **concorrentes do mesmo certame**; o portal liga contratadas do mesmo órgão em qualquer época e objeto. | Participantes do certame (atas do pregão). Sem isso, exigir ao menos mesma categoria de objeto e período sobreposto. |
| `contato_mesmo_orgao` (8) | T11 | Idem; TCU exige indícios convergentes | **Fraco sozinho** (endereço de contador, grupo legítimo). | Idem. |
| `cnpj_divergente` (5) | T19 | Nenhuma: é qualidade do dado | **Não é indício de fraude.** | Mostrar como aviso de dado, fora da soma (decisão). |
| `valor_alto` / `valor_medio` (10/5) | T18 | Nenhuma: é materialidade | **Não é indício.** Faz todo grande fornecedor subir. | Separar materialidade do risco: ordenar a fila por risco e depois por valor (decisão). |
| `contrato:sancionada_na_assinatura` (30) | T07 | Lei 14.133, art. 14, III; CP art. 337-M | **Sim.** É o mais assertivo do score por contrato. | — |
| `contrato:emergencial` (15) | T15 | Lei 14.133, art. 75, VIII; TCU (emergência por inércia) | **Parcial.** Emergencial em si é lícito. O que a lei veda é **prorrogar e recontratar a mesma empresa** e passar de 1 ano. **Aplicado em 26/11/2026:** fator novo `contrato:emergencial_irregular` (25), pendente de conferência em produção. | — |
| `contrato:contratacao_direta` (8) | T15 | CP art. 337-E (só a direta **ilegal**) | **Fraco.** Dispensa e inexigibilidade são lícitas. | — |
| `contrato:aditivo_apos_fim` (15) | T16 | Contrato extinto não se adita (doutrina); tolerância de 30 dias | **Sim, com a tolerância.** Referência específica não conferida nesta pesquisa. | — |
| `contrato:pago_acima` (15) | T16 | Lei 14.133, art. 125 (25%) | **Sim**, corrigido em 25/11 (#10). | — |
| `contrato:vigencia_longa` (8) | T16 | Lei 8.666, art. 57, II (60 meses); Lei 14.133, arts. 106 e 107 (até **10 anos**) | **Só para a 8.666.** Contrato contínuo da 14.133 pode durar 10 anos: 60 meses ali não é irregular. **Aplicado em 26/11/2026:** limite por regime (60 meses na 8.666 e na 13.303; 120 na 14.133). | — |
| `contrato:muitos_aditivos` (8) | T16 | OCP R064/R069; Fazekas (validação fraca) | **Fraco.** Contar aditivos mistura reajuste com acréscimo. | Fator "acréscimo acumulado acima de 25% (50% em reforma)" somando os valores dos aditivos do Diário. |
| `contrato:prorrogacoes_curtas` (10) | T16 | Lei 14.133, arts. 106 e 107 (prorrogação lícita); desenho em `prorrogacoes-curtas.md` | **Sinal de planejamento, não de ilegalidade.** Piso de 7 dias por causa de data lida com ruído. | Medição em produção: 17 contratos. |
| `contrato:rescindido` (5) | T19 | Nenhuma | **Não.** | — |
| `contrato:valor_alto` / `valor_medio` | T18 | Materialidade | Ver acima. | — |
| `contrato:empresa_alto` / `empresa_medio` (20/10) | T19 | Herança do score da empresa | **Conta duas vezes** os mesmos fatores. | Decisão. |
| `contrato:prazo_curto` (15) | T14 | Lei 14.133, art. 55; OCP R003; Fazekas (forte na Hungria) | **Legal, sim (8 dias úteis é o menor mínimo).** Evidência empírica **conflitante**: Decarolis achou efeito pequeno contra casos investigados. | Lacuna A7 (serviços 10, engenharia 25 dias úteis) pelos itens do PNCP. Peso 15 alto para evidência conflitante. |
| Coincidências de datas (fora do score) | T05, T08 | TCU Ac. 1.691/2020; Operação Antracito (sócios ligados, empresa nova) | **Ficar fora do score tem respaldo:** sem validação, e a data de entrada da Receita atrasa. | — |

## Indícios bem fundamentados que o portal não tem

Em ordem de prioridade: ganho de assertividade sobre o custo de obter o dado.

| # | Indício | Tipologia | Fundamento | Dado e onde | Custo |
|---|---|---|---|---|---|
| 1 | **Emergencial recontratado** (mesma empresa, mesma unidade, emergencial seguido) **ou acima de 1 ano** (aplicado em 26/11/2026) | T15 | Lei 14.133, art. 75, VIII; TCU Ac. 1.156/2020 | SIGA (`emergencial`, datas, unidade) e Diário (vigência). **Já no banco.** | Baixo |
| 2 | **Acréscimo acumulado acima de 25%** (50% em reforma) | T16 | Lei 14.133, art. 125; 8.666, art. 65, §1º (este não conferido nesta pesquisa) | Valores dos aditivos no Diário (`contratacao_instrumento.valor`). Já no banco; a qualidade da leitura do valor do aditivo precisa de conferência. | Médio |
| 3 | **Desconto nulo ou excessivo** | T17 | Transparência Brasil; OCDE; Cardinal R058; art. 59, §4º | `pncp_compra` já tem valor estimado e homologado (por compra). Por item: endpoint de resultados do PNCP (`percentualDesconto`, `valorUnitarioHomologado`), não coletado. | Baixo (compra) / médio (item) |
| 4 | **Porte e capital incompatíveis com o valor** (MEI ou ME/EPP com contratos acima do teto de faturamento; capital social irrisório) | T05 | Transparência Brasil 2.2 d); TCU Ac. 1.691/2020 | Receita (`Empresas`: capital social, porte; Simples/MEI). Dump já baixado em `C:/projetos/dados-receita-cnpj`, colunas não carregadas. Tetos da LC 123 a conferir. | Médio |
| 5 | **CNAE sem relação com o objeto** | T04, T05 | Transparência Brasil 3.4; Banco Mundial (fachada) | Receita (`Estabelecimentos`: CNAE principal e secundários) e uma tabela CNAE → categoria de objeto. | Médio |
| 6 | **Proposta única** e **licitantes ligados no mesmo certame** | T13, T11 | Fazekas, FMI (o indicador mais validado); TCU Ac. 754/2015, 1.798/2024; Lei 14.133, art. 14, V | Participantes e propostas de cada certame. **O PNCP não publica** (conferido no Manual de Integração, item 11.17). Fonte possível: atas do pregão no SIGA/Compras RJ, **não verificada**. | Alto; primeiro verificar se a fonte existe |
| 7 | Cartel (rodízio, cobertura, preços idênticos, variância de lances) | T12 | TCU Ac. 1.280/2025; OCDE; Imhof (screens validados na Suíça) | Todos os lances. Mesma dependência do item 6. | Alto |
| 8 | Doação eleitoral de sócio a quem contrata | — | Velasco et al.; Michiles Jr. (atributo) | TSE (público). Decisão de política: dado pessoal de pessoa física e risco de leitura política. | **Feito em parte (26/11/2026):** D (parlamentar sócio) e B (sócios em bloco), fora do score; ver `docs/doacoes-eleitorais.md` |
| 9 | Desvio por fornecedores de OS | T20 | Operações Favorito e Antracito | Prestação de contas das OS (não coletada) | Fora de alcance |

## Calibrar com os casos do próprio portal

A literatura recomenda calibrar limiares com os dados locais e revalidar com o tempo. O portal já guarda o rótulo que falta:
cada marcação de falso positivo ou de "manter" em `risco_revisao`. Com algumas dezenas de casos revisados por fator, a taxa de
falso positivo por fator (marcações de falso positivo sobre fatores revisados) é a primeira **validação local**, e pode entrar no
catálogo como `validacao_local`. Isso responde à lacuna A5 sem importar pesos de outro país.
