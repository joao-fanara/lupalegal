# Plano de implementação da consulta às leis estaduais da ALERJ

**Status em 09/12/2026** — acervo com 11.537 leis identificadas de 1975 a 2026, das quais 5.993 com texto publicado e 5.544 com identificação e ementa. A extração do Diário foi corrigida (LEI como ato numerado e corte da capa por coluna), o acervo de 2008 a 2026 foi reextraído e a planilha da SEPLAG entrou como fonte de identificação. A sondagem direta da ALERJ segue bloqueada por certificado expirado. O plano de ingestão recorrente, integração MySQL e consumo pelo Lupa Legal permanece em execução por fases. [Diagnóstico e 24 buscas de referência](2026-12-08-alerj-fase-0.md) · [Seção publicada](https://doerj.rio/leis).

**Relações entre leis em 09/12/2026.** A ficha ganhou a lista e o grafo das alterações e revogações declaradas, com artigo, dispositivo, trecho e publicação de origem. 1.545 leis declaram relações. A 11.182/2026 liga à ficha da 8.203/2018 (identificação pela SEPLAG), e a 8.203 mostra a inversa “foi alterada pela 11.182/2026”.

**Objetivo principal.** Permitir que qualquer cidadão encontre uma lei estadual pelo número ou pelo assunto e leia o texto no doerj.rio, inclusive no celular, sem abrir um PDF quando a íntegra estiver disponível.

**Objetivo secundário.** Fazer do acervo uma fonte que o Lupa Legal possa usar para abrir o fundamento de um ato, conferir a norma aplicável e selecionar casos para revisão humana.

**Arquitetura proposta.** Coleta Python em lote, catálogo MySQL próprio no DOERJ e consulta em PHP. O portal serve os dados locais mesmo durante indisponibilidade da ALERJ. O Lupa Legal recebe um produto de dados versionado do mesmo catálogo.

## 1. Diagnóstico e decisões

- O DOERJ reúne extração de PDFs, carregamento, busca textual MySQL e fichas PHP. A nova coleção aproveita esse padrão e recebe entrada própria em `/leis`, convivendo com `/busca` e as fichas de atos.
- O Radar SECTI tem adaptador Python para proposições no Lotus Domino. Decodificação e tratamento de links oferecem referência, enquanto as fichas de leis exigem parser próprio. O Radar mantém a responsabilidade pela tramitação dos projetos.
- A Biblioteca da ALERJ declara cobertura estadual desde março de 1975 e informa disponibilidade de íntegra para ordinárias e complementares. As duas listagens e a ficha de exemplo mostram número, ementa, texto e, conforme o registro, situação, PL e data de publicação. O alcance real e a disponibilidade a partir do servidor ainda precisam ser medidos. [Biblioteca](https://www.alerj.rj.gov.br/Alerj/Biblioteca) · [Ordinárias](https://alerjln1.alerj.rj.gov.br/contlei.nsf/Formularios/LeiOrd) · [Complementares](https://alerjln1.alerj.rj.gov.br/contlei.nsf/Formularios/LeiComp) · [Ficha de exemplo](https://alerjln1.alerj.rj.gov.br/contlei.nsf/c8aa0900025feef6032564ec0060dfff/f49fefb04296c87a03258df80044901b)

| Referência ou alternativa | Decisão proposta |
| --- | --- |
| LexML separa norma, versão e dispositivo e especifica identificadores persistentes | Adotar essa distinção no modelo e guardar URN verificável quando disponível. A chave local funciona para todo o catálogo. [LexML](https://projeto.lexml.gov.br/) |
| LexML Linker reconhece remissões em texto | Usar como referência para um teste de reconhecimento. Começar com número, tipo e ano explícitos e adotar dependência somente se a amostra mostrar ganho. [LexML Linker](https://github.com/lexml/lexml-linker) |
| Extração exclusiva dos PDFs do DOERJ | Usar a estrutura HTML da ALERJ para iniciar. Reaproveitar o Diário para conferir a publicação e, quando houver correspondência verificável, recuperar textos faltantes. |
| Raspagem própria no Lupa Legal ou acesso ao banco do portal | Preferir exportação versionada para que o consumidor possa validar, importar, repetir uma revisão e operar com o último lote válido. |

## 2. Escopo e critérios da consulta pública

- Leis ordinárias e complementares estaduais de todos os assuntos. Piloto com 2025 em diante e leis históricas priorizadas por buscas reais. Ampliação por lotes em direção ao acervo declarado desde 1975, conforme cobertura medida. Decretos, emendas e outras espécies ficam para decisão posterior.
- Entrada **Leis estaduais** no menu. Busca aceita `Lei 11.182`, `11182/2026`, `LC 219`, termos e frases do texto. Identificação exata vem primeiro. Resultados sem ano ou tipo explícito exibem as alternativas com rótulos distintos. Filtros iniciais por tipo e ano.
- Resultado com número, data, ementa e trecho. Ficha com endereço estável, íntegra em HTML, âncoras por artigo quando o texto permitir, navegação por teclado e links para a ficha da ALERJ e a publicação no DOERJ quando vinculada. Informar quando há somente ementa ou texto parcial.
- Mostrar cobertura por tipo e ano, data da última atualização bem-sucedida e significado da situação informada pela ALERJ. Identificar texto original, texto como consultado na fonte ou consolidação publicada, conforme evidência disponível. Texto vigente em uma data específica exige prova da versão aplicável.
- Meta proposta de aceitação com a amostra da fase 0. Recuperar 100% dos registros importados por número e tipo quando fornecidos, colocar a lei esperada entre os cinco primeiros resultados em pelo menos 80% das buscas por assunto testadas e permitir ler a íntegra no portal em pelo menos 90% das buscas da amostra com texto recuperável. Registrar os denominadores, as lacunas e o resultado no celular. Acompanhar buscas sem resultado e uso do link para PDF como indicadores de melhoria, sem registrar consultas identificáveis.

## 3. Modelo e operação

| Entidade | Responsabilidade |
| --- | --- |
| Norma | ID local estável, jurisdição, tipo, número, ano, datas conhecidas, ementa e URL canônica. Usar jurisdição, tipo, número e ano para encontrar candidatos. Validar a identidade com cabeçalho, ID de matéria ou referência oficial. Preservar separadamente ocorrências com a mesma numeração e conteúdo divergente, como as duas publicações identificadas como Lei 10.444/2024. |
| Documento de origem | Identificador e URL da fonte, edição, parte e página do DOERJ quando disponíveis, coleta, hash e estado da extração. A mesma lei pode ter registros ALERJ e DOERJ. |
| Versão observada | Texto preservado, tipo da versão, hash e data de observação. Guardar datas de efeito somente quando documentadas. Uma mudança observada na ficha não determina por si só a data de vigência. |
| Relação | Referência a PL, publicação ou outra norma, com tipo, trecho, origem e estado de validação. Conflitos e referências ambíguas seguem para revisão. |
| Lote | Janela, contagens por tipo e ano, falhas, duplicatas, cobertura e horário da última promoção válida. |

Coletar com paginação, identificação do cliente, limite de frequência, retentativas com intervalo e respeito às condições de acesso da fonte. Verificar comportamento a partir do servidor. Programar tentativa diária somente após medir a fonte. Revisitar uma janela recente e reconciliar anos anteriores por lotes para capturar correções e mudanças. Carregar em área de preparação, validar contagens e promover de forma atômica. Reexecuções preservam chaves e versões. Timeouts, listagens vazias e mudança de HTML mantêm o último lote válido, geram diagnóstico e preservam o ponto de retomada. O plano de reversão desativa a navegação e a promoção de lotes e mantém o acervo restaurável a partir da versão anterior.

## 4. Fases de implementação

### Fase 0 — Medir a fonte e as buscas reais

- [ ] Montar amostra de 20 a 30 leis procuradas por usuários ou, se faltarem relatos, usar buscas representativas identificadas como simuladas. Cobrir anos recentes e antigos, ordinárias e complementares, retificações e registros incompletos.
- [ ] Testar listagem, paginação, codificação, fichas e retomada no ambiente de coleta. Medir disponibilidade, íntegra recuperável, links oficiais e divergências com o DOERJ. Registrar cobertura por ano e custo da recuperação via PDF.
- [ ] Registrar resultados e fechar o recorte público. Se o catálogo tiver lacunas que comprometam o critério de aceitação, separar o esforço de recuperação por PDF na estimativa.

### Fase 1 — Coletar e armazenar

- [ ] Criar testes de parser e carga em `tests/test_alerj_leis.py`, com amostras de páginas públicas, paginação, acentos, datas, texto parcial, duplicatas, retificação e falha intermediária.
- [ ] Implementar `tools/alerj_leis.py` e migração numerada em `backend/db/`, seguindo o padrão encontrado no repositório. Usar coleta sem gravação para conferir a amostra, repetir a carga e provar a preservação do último lote em caso de falha.
- [ ] Conferir texto e metadados contra fonte em amostra estratificada. Registrar taxas e motivo das lacunas.

### Fase 2 — Publicar busca e fichas no DOERJ

- [ ] Implementar consultas em `app/Leis.php`, páginas em `app/Views/` e rotas em `public/index.php`. Reaproveitar layout, filtros e paginação do portal. Sanitizar conteúdo importado antes de renderizar, parametrizar SQL e limitar paginação e tamanho de consultas.
- [ ] Cobrir busca exata, busca temática, filtros, lei incompleta, origem, teclado, celular, links, 404 e regressão de `/busca` e `/ato/{id}`. Examinar tempo de resposta com acervo representativo, inclusive termos comuns.
- [ ] Rodar pipeline e testar o caminho completo em homologação. Documentar monitoramento e reversão. Revisar títulos, URLs canônicas, política de indexação e respostas HTTP. Qualquer abertura a buscadores fica condicionada à decisão explícita sobre as páginas de leis.

### Fase 3 — Expandir o histórico

- [x] Importar anos em lotes retomáveis, em ordem guiada pelas buscas e lacunas do piloto. Comparar inventário da fonte com itens encontrados, textos completos, parciais e faltantes. Feito em 09/12/2026 para 2008–2026 (5.076 edições reextraídas, 6.285 registros); a identificação de 1975–2007 veio da planilha da SEPLAG, sem texto.
- [ ] Para lacunas relevantes, localizar edição, parte e página no DOERJ. Quando recuperar íntegra de PDF, conferir a identidade e a qualidade da extração antes de exibir. Publicar cobertura medida e continuar a reconciliação periódica. Parcial: 836 leis de 2008 em diante seguem sem texto (Parte II e edições ausentes do acervo de PDFs); 96 leis da planilha seguem sem ficha por data ambígua ou numeração divergente.

### Fase 4 — Entregar dados e testar cruzamentos no Lupa Legal

- [ ] Publicar exportação JSONL compactada, de leitura, com manifesto de esquema, hash, geração e contagens. Cada norma leva chave estável, versão, fonte, datas conhecidas, link e relações verificáveis. Definir frequência e endereço de distribuição na implementação.
- [ ] No repositório do Lupa Legal, validar o manifesto, importar de modo idempotente para área de preparação e preservar o último lote válido. Vincular referências explícitas dos atos por jurisdição, tipo, número e ano quando suficientes. Exibir artigo, trecho, fonte e a versão aplicável quando demonstrável. Deixar referências ambíguas sem vínculo automático.
- [ ] Comparar a revisão de 30 a 50 casos já examinados, com e sem a ficha normativa. Incluir casos confirmados, falsos positivos e inconclusivos, e uma amostra fora do topo. Medir referências recuperadas, vínculos errados, casos com evidência adicional, descartes fundamentados e tempo mediano de revisão. Manter a pontuação vigente durante o piloto.
- [ ] Considerar regras automáticas em proposta posterior, apenas com evidência de ganho. Verificar âmbito, órgão e data do ato, exceções e versões. Para qualquer fator novo, revisar o topo da fila em produção, registrar falsos positivos e atualizar o manual aplicável no mesmo commit, com as provas previstas pelo projeto.

## 5. Estimativa

### Evolução da ficha — relações entre leis

**Estado em 09/12/2026 — implementado no piloto.** `tools/doerj_leis_relacoes.py` lê a ementa e o corpo de cada publicação e grava as relações no catálogo; `Leis::relacoes` agrupa, resolve o alvo e calcula a relação inversa; `LeisGrafo` desenha o SVG no servidor e `_lei_relacoes.php` monta a lista com o mesmo conteúdo. A leitura só aceita o que a própria lei declara — citação, veto e fórmula de estilo ficam de fora —, e o texto entre aspas é descartado antes da leitura. As 42 declarações saem de cinco leis: 11.182 → 8.203/2018 (caput do art. 2º), 11.246 → 2.174/1993 (ementa e arts. 2º e 4º), LC 226 → LC 15/1980 (altera e revoga dispositivos), 10.434 → 5.645/2010 (Anexo) e LC 215 → LC 106/2003 (28 dispositivos alterados e 3 revogados). Nenhuma norma atingida está no catálogo: o nó sai como “fora do catálogo” e a lista leva à publicação de origem; o link para a ficha local e a seta inversa foram provados com catálogo sintético. Pendente para a fase 3: incluir as normas alteradas no acervo (a 8.203/2018 e a 2.174/1993 são as primeiras candidatas), revisar a amostra com o olho e reaproveitar as relações na exportação ao Lupa Legal.

Começar pela lista de alterações e revogações e oferecer o grafo com a lei aberta no centro e suas relações diretas. Cada lei no grafo é um link para a ficha local ou para referência oficial identificada quando ainda estiver fora do catálogo. A lista oferece o mesmo conteúdo e navegação por teclado. Rótulos e setas informam o verbo e a direção, com marcação textual para revogação parcial ou total. A exibição da relação inclui artigo, trecho e publicação que a sustenta. Relações sem alvo confirmado permanecem pendentes para revisão.

Reaproveitar o extrator existente em `tools/doerj_relacoes.py` e as referências que `Acervo::ato` já carrega. Validar identidade, republicação, número e espécie antes de associar uma relação à lei do catálogo. Cobrir nos testes menção sem efeito normativo, veto, revogação parcial e numeração corrigida. Começar pela Lei 11.182/2026, que altera a Lei 8.203/2018, e pela Lei 11.246/2026, que altera a Lei 2.174/1993. Esses vínculos poderão integrar a exportação versionada para o Lupa Legal.

| Entrega | Dias úteis de uma pessoa |
| --- | --- |
| Piloto público, fases 0 a 2 | 5 a 8, se a fonte responder com regularidade e oferecer texto aproveitável |
| Ampliação histórica, fase 3 | Mais 4 a 8, a recalibrar pelo volume de lacunas, PDFs e conferência |
| Exportação, vínculo inicial e piloto no Lupa Legal, fase 4 | Mais 3 a 6, com amostra já rotulada e revisão disponível |

A fase 4 pode começar com o catálogo do piloto, após estabilizar as chaves e a procedência. A soma sequencial de 12 a 22 dias úteis é uma ordem de grandeza. Construir texto consolidado por data e ampliar cruzamentos para novas espécies normativas exigem estimativas próprias.

## 6. Qualidade e decisões pendentes

- Comandos previstos na implementação: `python -m unittest discover -s tests -v`, `php -l` nos arquivos PHP tocados, provas HTTP e MySQL do módulo no padrão do README e execução do workflow [quality.yml](../../../.github/workflows/quality.yml). Coleta real avaliada separadamente dos testes determinísticos. Publicação depende do aceite cidadão e do teste de falha e recuperação.
- Decidir com a amostra quais anos antigos entram no lançamento e qual proporção justifica recuperar PDFs. Confirmar com a operação disponibilidade de coleta, frequência aceitável e política de indexação da seção. Confirmar com o Lupa Legal quem revisa a amostra e o formato de entrega antes de implementar o consumidor.
- Registrar por fase em [REQUIREMENTS](../../../REQUIREMENTS.md), [ARCHITECTURE](../../../ARCHITECTURE.md) e [STEPS](../../../STEPS.md) a cobertura medida, os limites, os comandos executados e o resultado das provas.
