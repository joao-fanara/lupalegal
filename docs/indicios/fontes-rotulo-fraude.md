# Fontes para um rótulo de fraude (pesquisa de 09/12/2026)

Motivo: o teste retroativo (documento 18) mostrou que a sanção estadual comum mede **inexecução**. Para medir os fatores de conluio e direcionamento é preciso um rótulo de **fraude**. Tudo abaixo foi conferido em 09/12/2026 lendo a fonte, salvo onde está marcado "não verificado".

| Fonte | Onde | Identifica a empresa? | Data? | Histórico? | Alcance | Situação |
|---|---|---|---|---|---|---|
| Sanções do SIGA com motivo de fraude ("atos ilícitos visando frustrar os objetivos da licitação… conluio", "improbidade administrativa", inidoneidade) | já na base (`siga_sancao`) | CNPJ | efetivação | sim | estado do RJ | **pronta**: cerca de 140 registros desde 2013, a maioria de 2022 em diante |
| Processos administrativos de responsabilização (Lei 12.846) publicados no Diário | já na base (694 atos) | no texto (exige extração) | publicação | sim | estado do RJ | precisa extrair empresa e fase |
| CGU-PJ: processos de responsabilização de empresas no Executivo federal | `https://dadosabertos-download.cgu.gov.br/CGUPJ/CGUPJ.csv`, mensal | **não**: `Entidade` é o órgão público que conduz o processo; a empresa não aparece (só a contagem de investigados) | instauração e fase | sim | federal | **não serve como rótulo** (corrigido em 09/12/2026, ver abaixo) |
| CEIS/CNEP com fundamentação de fraude | já na base (`sancao_federal`) | CNPJ | início | **não**: a CGU tira as vencidas | nacional | usar só em corte recente, com ressalva |
| Licitantes inidôneos do TCU | API pública por POST: `certidoes.apps.tcu.gov.br/api/publico/responsaveis-inidoneos-com-paginacao` | CNPJ | acórdão e trânsito | **não**: só os 123 vigentes | nacional | pouco útil como rótulo; serve como fator |
| Débitos e multas do TCE-RJ | API `dados.tcerj.tc.br/api/v1/penalidades_ressarcimento_estado` | **não** (só processo e órgão) | sessão | sim (1.109 registros) | estado | não serve como rótulo de empresa |
| Condenações por improbidade (CNJ) | consulta pública; web service restrito a órgãos públicos | CPF/CNPJ | trânsito | sim | nacional | sem download em massa: inviável agora (não verificado se mudou) |

Achado à parte: a API do TCE-RJ publica licitantes vencedores e perdedores dos **municípios** (`licitante_vencedor_municipio`, `licitante_perdedor_municipio`). É fonte para ampliar a cobertura aos municípios, não rótulo.

## Proposta

Um rótulo **R5 (fraude)** que junta, por raiz de CNPJ e data:

1. sanções do SIGA com motivo de fraude (pronto);
2. processos de responsabilização publicados no Diário (extrair empresa e data);
3. CEIS/CNEP com fundamentação de fraude, só para o corte de 2024.

O teste retroativo ganha R5. Limite esperado: poucos casos por janela (dezenas), então os intervalos serão largos; o resultado diz se há sinal, não quanto exatamente.

## Correção de 09/12/2026: o CGU-PJ não identifica a empresa

A primeira leitura tomou a coluna `Entidade` como a empresa processada. É o órgão que conduz o processo: carregado em produção, o casamento por nome achou 12 raízes, todas de órgãos públicos (Ministério da Fazenda, Correios, Banco do Brasil, Caixa, universidades federais). O arquivo só informa quantos foram investigados, sem nome nem CNPJ. A fonte saiu do rótulo R5 e do cron. Lição: conferir o que uma coluna significa lendo os valores dela, não o nome.
