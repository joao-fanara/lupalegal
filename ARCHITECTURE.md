# ARCHITECTURE.md — Portal de Normas DOERJ

## Movimento informativo — candidato 26/12/2026

O CSS de apresentação e o script local dashboard-motion.js são progressivos e carregados somente pelas duas views interessadas. IntersectionObserver marca as regiões visíveis uma única vez, sem consulta de dados nem armazenamento. O SVG usa pathLength no polígono existente, sem mudar seus pontos; barras preservam as classes fatia, rótulos e links. A comparação com GSAP/Motion não justifica dependência adicional. Redução de movimento e impressão anulam a animação. Na triagem, seletor CSS restrito a .triagem .dados > dt, com cores distintas nos temas, filete móvel e impressão monocromática. Nenhum código de regras, SQL, coleta, acesso ou publicação documental muda.


## Mesa documental B — reconstrução local, base 6ef693fb

A camada de apresentação PHP organiza o array existente de Leitura::caso() em coluna de fatos/raridade/roteiro e lateral de documentos a pedir e fontes. O chamador passa âncoras existentes para relações, limites e minutas (condicional); não há consulta nova. O componente _evidencias.php escapa textos, usa SVG estático e details/summary nativo para aviso e método. CSS grid empilha no celular e na impressão. Não altera domínio, SQL, fatores, limiares ou execução. P1–P3: chamada de minutas ocorre uma única vez, saída reutilizada e link condicionado ao id efetivamente emitido; referências IA verificadas abrem anotações no servidor; âncoras focáveis e margem sticky sem JS, ressalva visível e base vazia sem sentinel apresentado como medida. Sem dado real ou nova dependência. Versão reconstituída após perda do scratch, não recuperação byte a byte.


## Modo sombra das cláusulas de habilitação — 24/12/2026 (não implantado)

`sombra/avaliar.py` é um programa avulso: nada em `app/`, `public/`, `tools/` ou no cron o importa, e um teste garante isso. Lê um manifesto e arquivos
locais, troca pacotes e pareceres por pasta e grava só na saída privada. Depois de carregar, o processo recusa rede, banco, outros programas e arquivos
de fora (`sys.addaudithook`). `sombra/referencia_clausulas.py` é o blob `2e5afa8`, conferido a cada uso; não é código de produção. Detalhes em
[docs/indicios/sombra-clausulas.md](docs/indicios/sombra-clausulas.md).

## Transição editorial e arquitetura de módulos — 18/12/2026

Guia em [Transição do LupaLegal](docs/transicao-lupalegal.md).

**Arquitetura atual.** A fase editorial foi publicada em produção em 18/12/2026; o checkout foi reconciliado localmente em 19/12/2026, sem novo deploy, push ou alteração da produção, e essa reconciliação foi depois versionada no commit `4da49cf`. `app/Views/painel/_layout.php` continua sendo o catálogo único dos destinos dos menus largo e móvel, agrupados por tarefa. Produção e checkout têm **21 destinos**, incluindo Contratos da ALERJ e Licitações da ALERJ, e manual **1.79**; o HTML local é byte a byte idêntico ao publicado. `entrada.php` apresenta o percurso publicação → reunião → relações → conferência; sua prévia usa `details`/`summary` para abrir os quatro grupos sob demanda, sem JavaScript. `geral.php` usa `Empresas::riscosEmCache()` e `riscosContratosEmCache()` somente para contagens factuais e datas, sem ranking, fatores, exposição de órgãos ou mapa; não inclui mais `_mapa.php` nem `_orgaos.php`, e preserva a consulta e o resumo de `risco_revisao` que já existiam em produção. A busca tem rótulo visível e uma ação principal; os quatro atalhos trazem explicação própria; o percurso é uma região da abertura, não um cartão dentro de outro. `painel.css` e `lupa.css` fazem o refinamento visual sem nova dependência ou alteração em `Empresas::PESOS`, `PESOS_CONTRATO`, fatores, limiares ou casamento. Os artefatos do archify foram regenerados sobre o código commitado e estão em dia; as cópias públicas da auditoria foram sincronizadas.

**Configuração dos dossiês em produção.** Os sete arquivos continuam fora do repositório em pasta privada. A chave não secreta `dossies_dir` de `config/config.php` passou a apontar explicitamente para esse diretório, porque o processo web não herda `HOME` de forma confiável e apresentava lista vazia apesar de os arquivos existirem. Nenhum código, conteúdo de dossiê ou credencial foi alterado. A configuração anterior tem backup fora do repositório.

**Prévia local isolada.** `package.json` expõe `npm run dev`; `scripts/preview.mjs` aceita `--host` e `--port`, localiza o PHP portátil ou o do PATH e cria um acesso fictício no banco de teste. `scripts/preview-router.php` serve somente `tmp/painel-http`, cópia produzida pelas provas PHP. O token existe apenas na memória do processo; `/` autentica na Visão geral fictícia e `/entrada` abre a página pública. Não há proxy de produção, leitura de `config/config.php` da raiz nem dependência npm.

**Arquitetura desejada, ainda não implementada.** `app/Modulos.php` será catálogo único de identificadores, dependências, rotas, POST, cron, testes e critérios de reativação. Estados e histórico ficarão em MySQL, com administração em `/interno/?p=modulos`. Funcionamento (`ligado`/`desligado`) e apresentação (`destaque`/`sob_demanda`/`oculto`) são eixos independentes. Guards de menu, rota, POST e cron consultarão o mesmo estado; desligar preserva dados e impede execução por caminho alternativo. O primeiro deploy modular deverá manter todos os estados atuais e provar paridade antes de qualquer mudança de visibilidade.

**Limite da evolução institucional.** O artigo da CGE-RJ inspira os percursos de demanda, processo, retorno e desfecho, mas não introduz Neo4j, leitura automatizada de autos do SEI, envio de e-mail ou novos fatores nesta transição. Essas decisões exigem requisitos e autorização próprios.

## Licitações da ALERJ: coletor de editais — 18/12/2026

Desenho em `docs/superpowers/plans/2026-12-18-licitacoes-alerj.md`. `tools/doerj_alerj_licitacoes.py --carregar` (cron, depois dos contratos da ALERJ) faz um pedido por letra (`https://transparencia.alerj.rj.gov.br/licitacoes?modalidade=<C|E|L|O|P|R|T>`) e lê os cartões `<article>` do SCL (HTML renderizado no servidor); a paginação do site não funciona (200 com "Não foi possível consultar o SCL"), então só as 20 primeiras de cada modalidade chegam (107 distintas em 18/12/2026) e a tabela guarda o que já foi visto. Grava `alerj_licitacao` (migração 079, chave `id_scl`, documentos em JSON, `visto_primeiro` só na inserção e `visto_ultimo` a cada carga) numa transação, mais `siga_extracao` 'ALERJ-LICITACOES'. Recusa a carga inteira (nada gravado, saída 0) com o erro do SCL, seção ou filtro ausente, cartão fora do formato, letra do cartão diferente da do filtro, total distinto < 50 ou < 80% do anterior; letra nova no filtro só avisa. `app/AlerjLicitacoes.php` (leitura pura; filtros abertas, ativas, suspensas, todas; o nome da modalidade é inferido do prefixo dos documentos) alimenta `/painel/alerj-licitacoes`, com menu depois de "Contratos da ALERJ". Sem vencedor nem CNPJ: não há ligação com empresa, ficha, score nem padrão. Os arquivos (ZIP) não são baixados; o painel liga para o site da ALERJ.

## Contratos da ALERJ na leitura por empresa — 18/12/2026

Desenho em `docs/superpowers/plans/2026-12-18-contratos-alerj.md`. `tools/doerj_alerj_contratos.py --carregar` (cron, depois do CADIM) lê a página `orcamento-e-financas/contratos/dados` do portal de transparência da ALERJ (HTML do Livewire, paginado por GET `?contratos=N`; o tamanho da página é o que a página 1 traz, 25 no site) e grava `alerj_contrato` (migração 078, chave número + CNPJ) numa transação, mais `siga_extracao` 'ALERJ-CONTRATOS'. Recusa a carga inteira se faltar o total declarado, se uma página vier sem cartão, se um cartão sair do formato, se a soma dos cartões diferir do total ou se o total cair abaixo de 20 ou de 80% do anterior. Só CNPJ com DV válido é gravado; outro documento é descartado sem rastro. A página mostra só os vigentes: o contrato que sai da lista fica com o `visto_ultimo` antigo. `app/AlerjContratos.php` (leitura pura, fora do score) cruza por raiz com o SIGA (`Empresas::sigaValido`), as sanções (`Empresas::sancoesDe`), `empresa_vinculo` e o nível do score por empresa só se já estiver em cache (`Empresas::riscosSeEmCache`, via `Interno::doCache`: nunca calcula nem grava). Alimenta `/painel/alerj-contratos` (menu depois de "Emendas") e o bloco "Contratos com a ALERJ" na etapa 03 da ficha; a ficha abre para a empresa que só consta nos contratos. Os CNPJs entram na exportação do `doerj_vinculos.py` para a Receita.

## CADIM da ALERJ como fonte de sanções — 18/12/2026

Desenho em `docs/superpowers/plans/2026-12-18-cadim-alerj.md`. **Estado atual, reconciliado localmente em 19/12/2026:** `tools/doerj_alerj_cadim.py --carregar` (cron, depois das emendas) lê o HTML de `transparencia.alerj.rj.gov.br/licitacoes/empresas-sancionadas` um tipo de sanção por vez (`?sancao=<valor>`, valores do `<select>`; a paginação do site devolve 200 com aviso de erro), recusa a carga inteira se alguma página não é do portal, traz o aviso de erro, tem registro incompleto ou se o total lido cai abaixo de 30 ou de 80% do anterior, descarta pessoa física (CPF sob o rótulo "CNPJ") sem gravar nem imprimir e troca `alerj_sancao` (migração 077) numa transação, mais `siga_extracao` 'ALERJ-CADIM' (total lido). `Sancionados::cadim` cruza com `siga_contrato` e `Emendas::lista` lê o CADIM na coluna e no filtro de sanção. Alcance pelo tipo: inidoneidade e proibição de contratar alcançam o Estado; suspensão, advertência e multa valem para o órgão que puniu. No RF-CAD-7, inidoneidade e proibição vigentes entram em `sancao_vigente`, os demais registros em `sancao_anterior`, e o CADIM também alimenta `sancionada_na_assinatura`, `sucede_sancionada` e o selo. `Empresas::sancoesDe` incorpora os registros à lista comum de sanções da etapa 03 da ficha, sem bloco CADIM separado. Suspensão aplicada pela ALERJ não impede contrato com o Executivo.

## Emendas parlamentares da ALERJ — proposto em 17/12/2026 (não implementado)

Desenho em `docs/superpowers/plans/2026-12-17-emendas-alerj.md`. Fluxo pretendido: `tools/doerj_alerj_emendas.py --carregar` (cron, depois da CGU) lê o JSON aberto de `cgpof.alerj.rj.gov.br` (`anos.json`, `emendas-<ano>.json` e a execução do índice diário ou fixo), valida contra a contagem declarada e grava `alerj_emenda` (migração 075) por ano numa transação, mais `siga_extracao` 'ALERJ-EMENDAS'. `app/Emendas.php` lê a tabela com `empresa_receita`, `siga_contrato` e as sanções, sem cache, para `/painel/emendas` e o bloco na etapa 03 da ficha da empresa. Leitura pura: fora de fator, score e padrão. Os CNPJs entram no `doerj_vinculos.py --exportar` para a carga da Receita.

## Boletim diário do SIGA — 17/12/2026

Fluxo: `tools/doerj_siga.py` regrava `siga_contrato` e, na mesma transação, `registrar_visto` atualiza `siga_contrato_visto` (código, primeira carga, última carga, reaparição; migração 073). `tools/boletim_siga.php` (último passo de `tools/doerj_cron.py`) lê os contratos cuja primeira carga é o dia, as reaparições e os itens do critério `Empresas::SIGA_ACIMA_MEDIANA`, chama `Boletim::avaliar` (pura, sem banco) e grava `siga_boletim` com REPLACE só depois de calcular. A tela `/painel/boletim` só lê `siga_boletim`. Fora do score e da fila; sem IA e sem e-mail.

## Fontes da CGE-RJ — 16/12/2026

**Estado atual.** A migração 040 alimenta o cruzamento nominal de `Empresas::servidoresEmpresas()` usado no score.
O fluxo `tse_doacoes.py` → `doerj_doacoes.py` → `empresa_doacao` já registra candidaturas e sustenta o indício D.
O coletor `doerj_cgu.py` valida e substitui CEIS/CNEP por cadastro. A última migração é a 072 (`risco_revisao`: `regra_versao`, `amostra` e as decisões `confirmado` e `inconclusivo`, RF-CGE-4).

**Arquitetura desejada, pendente.** [Especificação do programador e evidências](docs/fontes-cge-rj.md).

- **AD-CGE-1 · alta.** MySQL, a partir da 070, controle de lotes por referência e partição, um coletor Python por
  fonte, validação integral antes de publicação transacional e reversão por lote. Sem serviço externo na leitura da ficha.
- **AD-CGE-2 · alta.** Raiz explícita de CNPJ para PJ. Em PF, CPF mascarado mais extremos do nome normalizado,
  veto a ambiguidades e proteção adicional do nome completo no TSE. Separar hipótese, evidência datada e pontuação.
- **AD-CGE-3 · média.** Contexto com proveniência e cobertura, restrição de acesso aos cruzamentos individuais,
  consulta histórica sem retroagir a foto atual. Adiar pesos até revisão da fila. Sem Neo4j ou nova etapa de IA.
- **AD-CHV-1 · alta (17/12/2026, achado A9).** A chave de contrato do painel é a do agrupamento (`Contratacoes::chaveGrupo`: órgão|processo|tipo|número, sem fornecedor) mais `#` e a raiz do fornecedor, montada em `Empresas::chaveContratoPainel` dentro de `riscosContratos`, que roda por raiz; a base fica em `chave_contrato`, cortada para o total caber em 191 caracteres (`risco_revisao.chave`). A chave do agrupamento e a página pública `/contratos` não mudam (o agrupamento público ainda mistura fornecedores da mesma ata: pendência à parte). Compatibilidade: `/painel/contrato` busca a chave exata e, sem `#`, procura por `chave_contrato` (um item abre; vários mostram a página de escolha, sem abrir nenhum). Migração dos dados gravados em `tools/migrar_chave_contrato.php`, por plano e `--aplicar`, que não adivinha: a chave ambígua vai para o fornecedor que a ficha antiga abria e fica listada para conferência. Limite: `caminho_feedback.chave` tem 120 caracteres, então um retorno de caminho com chave qualificada maior que isso é recusado como "longa demais".

## Caminhos de verificação de benefícios fiscais — 15/12/2026

**AD-CAM-1. Método, não veredito.** `app/CaminhosBeneficios.php` lê as bases já carregadas e monta cartões
com um fato, uma pergunta, o que conferir, o que o painel não prova, fonte e links. O catálogo de trilhas é
constante em PHP, com texto revisado; não há geração por modelo de linguagem. Nenhum cartão entra em
`Empresas::PESOS`, `PESOS_CONTRATO`, nos fatores ou no nível. A ficha pública `/empresas/...` e o score
permanecem iguais.

**AD-CAM-2. Regras determinísticas e reutilização dos dados da ficha.** Os cartões da empresa partem dos
mesmos arrays já carregados na ficha (contratos, licitações, sanções, cadastro e benefícios). Para
o grupo, a regra consulta `empresa_vinculo` e as duas bases de benefícios, porque uma raiz beneficiária
pode não ser contratada e não aparecer na lista de vínculos da ficha. Para a linha do tempo, consulta
datas de eventos societários e cadastrais, sem expor nomes. A regra de período usa apenas a vigência da
SEFAZ; a CPPDE não informa vigência, e isso fica escrito no limite do cartão. Quando falta data, o cartão
não inventa intervalo.

**AD-CAM-3. Interface progressiva e acessível.** `app/Views/painel/_caminhos.php` desenha as trilhas como
linhas expansíveis (`details`/`summary`) e o roteiro copiável; `public/assets/js/caminhos.js` fecha as
linhas para deixar a lista compacta, reabre a trilha da âncora e abre todas antes de imprimir. Sem
JavaScript, todas as linhas chegam abertas e legíveis. O CSS `public/assets/css/painel.css` usa as classes
`caminhos*` e não cria cores de risco; a impressão mostra todas as trilhas e esconde apenas o retorno e o
roteiro copiável. Não há carrossel nem rotação automática.

**AD-CAM-4. Retorno estruturado.** A migração `071-caminhos-feedback.sql` cria `caminho_feedback`
(caminho, alvo, chave, resposta, acesso_id, criado), sem texto livre e sem CPF. O POST passa pelo mesmo
CSRF da sessão do painel em `public/painel/index.php`, na ação `caminho_feedback`; o modelo valida
caminho, alvo, resposta e tamanho da chave. A área interna lê os retornos em
`/interno/?p=retornos-caminhos`, para revisão de utilidade, clareza e falsos positivos. A página não
expõe token nem CPF.

**AD-CAM-5. Documentação e testes no mesmo commit.** `docs/fluxos/19-beneficios.md` ganha a seção dos
caminhos e as regras BEN-07 a BEN-10; `cobertura.json` classifica as
chamadas `CaminhosBeneficios::*` e as funções novas; o manual ganha o capítulo 29 com a seção leiga,
ilustração, biblioteca e roteiro; o instalador inclui a migração 071. Os testes ficam em
`tests/provar_caminhos.php` (regras, termos proibidos, validação e roteiro), `tests/provar_painel_http.php`
(renderização, rota, feedback e sessão) e `tests/provar_interno_http.php` (leitura dos retornos). A
auditoria e o archify são regenerados da árvore.

**AD-CAM-6. Limites explicitados.** Endereço, telefone ou e-mail em comum podem ser de contabilidade ou
escritório; sanção de outro ente pode não alcançar o Estado; a Receita não publica data de saída de sócio;
a renúncia da CPPDE é estimativa hipotética em cinco anos; o Diário costuma publicar apenas a vencedora
da licitação. Esses limites estão nos cartões e na biblioteca, para que a orientação não vire conclusão.

## Benefícios fiscais e incentivos (SEFAZ-RJ e CODIN) — 14/12/2026

**AD-BEN-1. Duas fontes, duas tabelas, o mesmo cuidado com a ligação.** `beneficio_fiscal` guarda a consulta pública
da SEFAZ-RJ (BEFIS), que já traz CNPJ de estabelecimento; `beneficio_cppde` guarda a planilha de deliberações da
CPPDE (CODIN), que não traz CNPJ. A raiz de oito dígitos é a chave da ficha nos dois casos. A planilha da CODIN é
ligada por `cnpj_origem` nesta ordem: processo SEI igual ao de um benefício da SEFAZ (uma única raiz), nome
empresarial exato contra a SEFAZ (uma única raiz) e nome já confirmado em `empresa_cnpj_razao` (sem origem
`aproximada`). Nome ou processo ambíguo fica com raiz nula, continua na base e não aparece em ficha. As cargas
marcam `presente = 0` no que não veio e fazem upsert pelo hash do conteúdo, preservando o histórico sem duplicar.
Nenhuma das duas tabelas tem CPF ou campo de pessoa física; benefício e incentivo ficam fora do score.

**AD-BEN-2. Coletores separados, com o mesmo contrato.** `tools/sefaz_beneficios.py` baixa o JSON do serviço usado
pela consulta pública (`befis-externo-service`) ou aceita um JSON salvo pela tela; o sítio pode responder um
desafio de navegador, por isso há `--navegador` opcional com Playwright, sem entrar em `requirements.txt`, e
`--arquivo` para a coleta feita à mão. `tools/codin_cppde.py` descobre o link do XLSX na página
`codin.rj.gov.br/cppde`, lê as abas com `openpyxl` (agora em `requirements.txt`) e divide cada célula em valor
numérico e texto original (`*_texto`). Os dois scripts normalizam nomes com `receita_razao.chave`, têm
`--autoteste` e gravam por conexão `doerj_prazos.ligar()`. Rodar SEFAZ antes de CODIN é o caminho que permite a
ligação pelo processo.

**AD-BEN-3. Ficha e grafo por um modelo só.** `BeneficiosFiscais::daEmpresa($raiz)` lê as duas tabelas com
`presente = 1`, devolve as linhas e uma lista `grafo` já montada por `paraGrafo()`: cada benefício da SEFAZ vira nó;
pedido da CPPDE com resultado exatamente "deferido" é anexado ao nó do mesmo processo ou vira nó próprio; pedido
indeferido ou baixado em diligência fica só na ficha. `_beneficios.php` desenha a etapa 03 com as duas tabelas, as
datas de carga e as ressalvas. A ficha também aceita empresa que só existe nas bases de benefícios: `empresa.php`
verifica `$beneficios` antes do 404, usa o nome/CNPJ da fonte e marca "só nas bases de benefícios".
`_grafo.php` só muda o desenho quando há benefícios: acrescenta um anel externo no alto (r 345, 270–450°), aumenta o
`viewBox` para 960×800, envolve o conteúdo existente em `<g transform="translate(0,140)">` e desenha o nó em
retângulo com a cor `--beneficio`. Sem benefício, o SVG é byte a byte o de antes. A exportação `GrafoExport::modelo`
recebe a lista completa e emite `tipo: beneficio_fiscal` e `fonte` SEFAZ-RJ ou CODIN/CPPDE no JSON e no GraphML.

**AD-BEN-4. Base consultável sem misturar com a fila.** `GET /painel/beneficios` passa pelo mesmo portão de sessão
do painel; `public/painel/index.php` carrega `BeneficiosFiscais` e entrega a `app/Views/painel/beneficios.php`.
A tela tem as abas SEFAZ-RJ e CODIN/CPPDE, busca por empresa, CNPJ, norma ou processo, paginação de 50 e link
para a ficha pela raiz. O item "Benefícios fiscais" entra em **Explorar**, depois da reorganização por tarefas publicada em 18/12/2026; antes ficava em Cruzamentos. a página de
entrada lista a nova tela. O pedido indeferido aparece na tabela da CODIN, marcado pelo resultado original, sem
virar nó.

**AD-BEN-5. Documentação e provas no mesmo commit.** `docs/fluxos/19-beneficios.md` e as regras BEN-01 a BEN-06
cobrem a base, a carga, a ligação, a ficha e o grafo; `cobertura.json` classifica as chamadas novas de
`BeneficiosFiscais`. O manual sobe para 1.47 com o capítulo 28, a tabela de telas, a periodicidade das fontes,
o Apêndice A.3 e o glossário. Provas: `tests/test_beneficios_fiscais.py` (parser e MySQL descartável),
`tests/provar_painel_http.php` (ficha só de benefícios, grafo, JSON/GraphML, lista e 403), `tests/provar_menu_painel.php`,
`tests/test_fluxos.py`, `tests/test_manual_painel.py`, `tools/auditoria_painel.py --verificar` e
`tools/archify_painel.py --verificar`. Publicado em produção em 15/12/2026. Agendar as cargas no cron fica para depois.

**AD-BEN-6. A carga local da Receita passa a incluir as empresas com benefício.** `tools/doerj_vinculos.cnpjs()`
soma à lista exportada as raízes com `presente = 1` em `beneficio_fiscal` e as linhas de `beneficio_cppde` com
CNPJ de 14 dígitos, além das contratadas e dos participantes de licitação do SIGA. As consultas às tabelas novas
só são acrescentadas quando `SHOW TABLES` confirma que a migração 064 foi aplicada; `UNION` tira repetições. O
arquivo continua sendo produzido no computador local (`doerj_vinculos.py --exportar`) e alimenta `receita_socios.py`,
`receita_vinculos.py` e `receita_linha_tempo.py`, que rodam contra a base de 7 GB fora do repositório. A próxima
carga local traz o cadastro e os sócios das empresas que só apareciam nos benefícios; a ficha delas passa a mostrar
esse quadro sem mudar o score das contratadas. Prova: `test_exportacao_para_a_receita_inclui_os_beneficios_presentes`
em `tests/test_beneficios_fiscais.py`. A migração 064 e as duas bases foram publicadas em produção em 15/12/2026;
a carga local da Receita que traz cadastro e sócios das novas raízes continua operacional, fora deste checkout.

**AD-BEN-7. A busca por CNPJ ignora a pontuação.** `BeneficiosFiscais::condicoes()` monta as condições `LIKE` das
duas abas da base de benefícios. Só para a coluna `cnpj`, o termo é reduzido a letras e números: o banco guarda o
CNPJ sem pontos, barra e hífen, e a busca literal não o encontrava quando o número era colado formatado. Os demais
campos continuam comparando o texto como digitado. A regra preserva CNPJ alfanumérico e não altera score, pesos,
fatores, limites, fontes ou cargas. Prova: `tests/provar_painel_http.php` procura pelo CNPJ fictício formatado nas
duas abas; manual 1.74 e fluxo 19 atualizados em 18/12/2026. Publicado em produção em 18/12/2026; a página do manual
em produção recebeu só os trechos desta correção e passou de 1.66 para 1.67.

## Tabela em cartões no celular — 13/12/2026

**AD-UI-4. Melhoria progressiva, sem trocar a tabela.** `public/assets/css/tabela-cartoes.css` traz a regra de cartão dentro de `@media (max-width: 760px)`; `public/assets/js/tabela-cartoes.js` lê o `<thead>` e copia o texto de cada coluna para `data-label` nas células, adiciona a classe `tabela-cartoes` e libera a rolagem do contêiner. O HTML continua uma tabela de verdade: o `<thead>` é recortado, não removido, e os `role` explícitos preservam a semântica quando o `display` muda. Sem JS, nada acontece e a tabela continua legível. O JS pula tabelas sem `<thead>`, as de Créditos (`.tabela-creditos-card`/`.tabela-credito-zoom`, que têm cartão próprio) e as com `rowspan`/`colspan` no corpo, para não deslocar rótulo. Os dois layouts (`app/Views/layout.php` e `app/Views/painel/_layout.php`) carregam os dois arquivos. Trava: `tests/test_tabela_cartoes.py` e verificação em navegador no celular e no desktop.

## Grafo exportável em texto — 13/12/2026

**AD-NAR-8. Exportação a partir do modelo, não do SVG.** `app/GrafoExport.php` recebe as mesmas listas que a ficha já carrega (sócios, vínculos, sanções, órgãos, indícios de doação e tomadas) e devolve `nos` e `arestas`; `empresa.php?grafo=json|graphml` serializa o modelo. O desenho continua em `_grafo.php`; a exportação leva as **listas completas**, sem o corte visual de 6/8/4 nós, e não tem coordenadas. Só a sessão do painel acessa; não há CPF nem CPF mascarado, e o nome do sócio vai porque é o elo da relação. JSON no formato `lupalegal.grafo/1`; GraphML padrão para Gephi/Cytoscape/yEd. Trava: `tests/provar_painel_http.php` (JSON/GraphML, contagens, aviso, ausência de CPF e 403 sem sessão).

## Ficha de contrato com storytelling — 13/12/2026

**AD-NAR-9. Seis etapas no HTML, a mesma coluna narrativa da empresa.** `app/Views/painel/contrato.php` passa a renderizar `<section class="ficha-etapa">` de 01 a 06, com `aria-labelledby` e o mesmo `ficha-etapa__cabeca` da ficha de empresa. O conteúdo continua saindo das peças existentes (`pn_pergunta_triagem`, `pn_fatores`, `pn_tres_perguntas`, `pn_preco_medicamento_tabela`, `pn_historico_contrato`, `pn_minutas`, `pn_texto_nao_mostra`), sem cálculo novo, sem chamada nova a `Empresas::*` e sem JavaScript novo. `painel.css` só acrescenta medida de leitura ao objeto e ao bloco de pontos; a ordem é a do HTML, no desktop, no celular e na impressão.

**Consequências.** A grade `.grade` sai da ficha do contrato. A pergunta e as datas continuam acima de "de 100 pontos" (RF-NAR-1); os fatores sobem para antes da ficha técnica e do custo; o histórico de publicações passa a vir antes das minutas; "O que esta ficha não mostra" entra na ficha completa. Os IDs `k-fat`, `k-dados`, `k-preco-med` e `k-his` são preservados para as âncoras e os links existentes. O resumo `?resumo=1` não participa. Trava: `tests/provar_painel_http.php` (ordem, copy e IDs) e `tests/test_narrativa_css.py` (etapas, impressão e ausência de reordenação por breakpoint).

## Ficha de empresa com storytelling — 13/12/2026

**AD-NAR-7. A narrativa é marcação e CSS; o HTML manda na ordem.** A ficha restrita continua renderizada no servidor por `app/Views/painel/empresa.php`, em sete `<section class="ficha-etapa">` com cabeçalho numerado e `aria-labelledby` apontando para o título de cada etapa. O conteúdo sai das mesmas peças de antes (`pn_bloco_triagem`, `pn_fatores`, `pn_tres_perguntas`, `pn_tcerj_secao`, `_grafo.php`, `pn_minutas`), sem cálculo novo, sem chamada nova a `Empresas::*`, sem JavaScript novo e sem mudança nos dados exibidos. A ordem é a do HTML; `painel.css` só espaça, desenha a coluna narrativa e mantém a mesma sequência no celular e na impressão.

**Consequências.** A grade de três colunas sai da abertura: as peças internas continuam `.painel`, agora empilhadas dentro de cada etapa. `pn_minutas` deixa a abertura e fecha a etapa 07. As sanções sobem para a etapa das fontes (03) e o bloco de sócio em comum com empresa sancionada fica na etapa das relações (04), como no wireframe. A ausência de fator virou uma explicação única, `pn_sem_sinal()` em `_pecas.php`, usada na ficha da empresa, na ficha do contrato e no resumo copiável. A ficha pública `/empresas/...` não participa. Trava: `tests/provar_painel_http.php` (ordem, copy e links) e `tests/test_narrativa_css.py` (seletores, impressão e ausência de reordenação por breakpoint).

## Relatório executivo do painel — 13/12/2026

**AD-REL-1. Exportador offline, sem dependência de runtime.** `tools/deck_triagem.py` lê o cache do score (`Empresas::riscosEmCache()`) e monta um spec 0.1 do [hire-your-mck](https://github.com/brianlee0113/hire-your-mck); o PPTX e o XLSX saem do `uvx hire-your-mck==1.4.0` (MIT), fora do servidor e fora do CI. Nenhuma classe, rota ou tela do painel muda, e o site não passa a depender de Python ou de PowerPoint.

**Privacidade por construção.** O agregado descarta `nome`, `cnpj`, `raiz`, `orgaos`, `unidades_siga`, `primeira`, o detalhe de `fatores`, `descartados`, `em_duvida` e `perguntas`; os casos viram letras. Antes de gravar, o exportador recusa CNPJ de 14 dígitos, CPF mascarado e nomes de empresa que tenham vazado, e o teste usa dados sentinela para provar o descarte. A saída fica em `relatorios/`, ignorada pelo git.

**Travas.** O `check` do formato (0 falhas, 0 avisos no piloto) e `tests/test_deck_triagem.py` + `--autoteste` (contas, pesos lidos do PHP, pseudônimos e privacidade). O renderizador não entra no CI: sem `uvx`, o spec continua sendo gravado e o comando explica o que falta.

## Navegação investigativa — 12/12/2026

AD-NAR-6. Preservar a cena pública sem dados e associar um details nativo. Na sessão, reutilizar Mapa::visao e pn_mapa_svg em modo compacto com uma única cor, sem escala de risco. O formulário GET leva à camada sedes e à âncora municipio.

AD-NAR-5 (implementada). HTML no servidor. Atalhos para filtros existentes, sem novo cálculo. A ficha recompõe a rota fixa da fila com parâmetros permitidos e âncora estável do item. Sem URL livre, cookie ou persistência da consulta.


## Narrativa investigativa no painel — 12/12/2026

Decisões do piloto do [estudo de UX de 12/12/2026](docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md) (RF-NAR-1 a 7; a pergunta C do RF-NAR-8 só muda texto, sem decisão de arquitetura). Está no ar no lupalegal.rio desde 12/12/2026; este repositório é a cópia pública do piloto, portada do repositório de origem em 12/12/2026.

- **AD-NAR-1. Datas estruturadas no item do score, não reconstruídas na tela.** `riscosContratos()` já tinha as quatro datas ao montar `sancionada_na_assinatura`, mas guardava só a frase. O item passa a levar `sancao_assinatura` (`inicio`, `fim`, `assinatura`, `publicacao`, `base`, `tipo`, `fonte`, `orgao`, `origem` diario|siga), só nos itens com esse fator. A leitura (eventos em ordem e frases) é uma função pura, `Empresas::leituraSancaoAssinatura()`, testável sem banco. Cache antigo sem o campo: a ficha cai no layout atual, sem erro.
- **AD-NAR-2. Um sinal só no piloto.** A narrativa por pergunta vale para `sancionada_na_assinatura`, como o estudo recomenda; os demais fatores continuam na lista, marcados como questões separadas. Generalizar depois do ensaio.
- **AD-NAR-3. Decisão do analista sem persistência.** O resumo recebe a decisão por POST (com CSRF) e a devolve na mesma página para imprimir ou copiar. Nada vai para banco, log ou URL. Histórico por equipe é P3 e depende de decisão sobre minimização e retenção.
- **AD-NAR-4. Sem JavaScript novo.** Tudo é HTML do servidor (`details`, `dl`, `ol`, formulário comum); o botão de copiar existente só melhora.

## Narrativa dos gráficos (storytelling) — 10/12/2026

**Decisão.** Nenhuma biblioteca de gráficos em JavaScript entra como dependência de runtime. Os gráficos continuam SVG gerado no servidor (regra de acessibilidade: a página lê inteira sem JS e sem CSS) e a narrativa vem de CSS puro, só como melhoria progressiva: o conteúdo existe por padrão e a animação só liga onde o navegador a suporta e o usuário não pediu menos movimento.

**Fontes consultadas** (licença e último push conferidos pela API do GitHub em 10/12/2026): [SandDance](https://github.com/microsoft/SandDance) (MIT), [VChart](https://github.com/VisActor/VChart) (MIT), [Flint-Chart](https://github.com/microsoft/Flint-Chart) (MIT), [Data Formulator](https://github.com/microsoft/data-formulator) (MIT), [AVA](https://github.com/antvis/AVA) (MIT), [RAWGraphs](https://github.com/rawgraphs/rawgraphs-app) (Apache-2.0), [ipyvizzu-story](https://github.com/vizzuhq/ipyvizzu-story) (Apache-2.0, último push em 26/02/2025). Todas compatíveis com a AGPL-3.0 do projeto.

| Ferramenta | Decisão | Motivo |
|---|---|---|
| RAWGraphs | bancada | exporta SVG estático para o manual e para páginas públicas, sem código no site |
| SandDance | bancada interna | exploração de padrões nos cruzamentos; o que valer vira SVG nosso |
| Data Formulator | bancada interna | consulta em linguagem natural serve para hipótese, não para evidência: o resultado não é reproduzível e envia dados a um modelo |
| AVA | inspiração | a legenda automática ("o que mudou") se faz em PHP, com regra fixa |
| Flint-Chart | adiado | depende de agente de IA para gerar o gráfico |
| VChart | rejeitado | canvas/JS, não renderiza sem script e duplica o SVG existente |
| ipyvizzu-story | rejeitado para o produto | Jupyter; exporta JS; manutenção parada |

**Cuidado de conteúdo.** Animação não pode sugerir culpa: o painel aponta indício, não prova (AGENTS.md). A narrativa mostra a ressalva ao lado do número.

**Piloto.** O gráfico "Vencimentos por mês" de `/painel/prazos` ganha, em `painel.css`, barras que crescem conforme a figura entra na tela, por `animation-timeline` ligada à `figure.grafico-mes` (a linha do tempo fica na figura, e não no `.grafico-mes__rolagem`, que é um contêiner de rolagem horizontal e deixaria a linha inativa). Tudo dentro de `@supports (animation-timeline: view())` e `prefers-reduced-motion: no-preference`. Trava: `tests/test_narrativa_css.py`.

**Vídeo.** Para explicar o projeto fora da página, a skill `product-reel` (Remotion). Não entra no site sem legenda e transcrição em texto.

## Fluxogramas de auditoria do painel — 06/12/2026

A pedido do usuário, a lógica do `/painel/` foi traduzida em fluxogramas para auditoria das regras de negócio por pessoas e por outros sistemas: [docs/fluxos](docs/fluxos/README.md). Estado em 06/12/2026, depois do parecer de auditoria independente da mesma noite.

**O que existe.** Dezessete documentos Mermaid escritos a partir do código; o catálogo `docs/fluxos/regras.json` (id, arquivo, função, trecho literal, linha, regra e efeito), com o total anunciado no README; e `docs/fluxos/cobertura.json`, que classifica cada chamada e cada função das telas como regra do catálogo ou apresentação. Travas: `tools/conferir_fluxos.py` deriva a linha de cada regra do trecho literal e acusa trecho sumido; `tests/test_fluxos.py` trava rotas, fatores, pesos, códigos de regra, cobertura e o total anunciado.

**Diagramas interativos (archify).** Duas páginas, visão geral e funções, geradas por `tools/archify_painel.py` com o archify na versão fixada (`ARCHIFY_VERSAO`, hoje 3.3.5, de github.com/tt-a1i/archify). As caixas citam código por âncora (`docs/fluxos/archify/ancoras.json`: símbolo definido ou trecho com início e fim), nunca por número de linha escrito à mão; o gerador calcula as linhas, exige que o código citado seja igual ao do commit fixado nos links e grava `autenticacao.json` com gerador, versão, revisão, data e SHA-256. A interface sai em pt-BR (`pt-BR.json`, base `examples/locales/pt.json` do archify, Apache-2.0, completada aqui). `tests/test_archify.py` refaz a conta sem Node: trecho começa no símbolo, página e fonte citam o mesmo, `lang="pt-BR"`, números de fatores iguais a `Empresas::PESOS`/`PESOS_CONTRATO`, nenhum cartão anuncia total de regras e o SHA-256 confere.

**Tela no painel.** `/painel/auditoria` lê só arquivos gerados em `app/dados/auditoria` por `tools/auditoria_painel.py`, no padrão do manual, com `docs/fluxos` como fonte única. Os fluxogramas são pré-desenhados em SVG pelo mermaid-cli (sem `foreignObject`, sem script), porque a CSP do painel não admite o Mermaid no navegador; um hash do texto e da configuração permite verificar sem o mermaid-cli. Os arquivos saem por rota PHP com lista fechada de nomes, sessão obrigatória e CSP por tipo (ACE-17). A página "Autenticação da peça" mostra a ficha e o SHA-256 de cada arquivo servido, e diz o que ainda não existe: ato de adoção da metodologia, norma de credenciamento de quem recebe o link e política de retenção.

**Alternativas avaliadas.** archify (Apache-2.0): bom para apresentação, não analisa PHP e limita três trechos por caixa, por isso é camada sobre o Mermaid e não a fonte. DMN (bpmn-io), code2flow, dephpend, Deptrac e tbls: estrutura ou ER, não regra. A busca no GitHub pela API não estava disponível na sessão; a comparação está em `docs/fluxos/README.md`.

O menu compartilhado apresenta **Fluxos** no grupo **Cruzamentos** e **Auditoria** no grupo **Ajuda**, com o mesmo destino no desktop e no celular.

## Exploração dos fluxos estaduais — 03/12/2026

O gráfico (04/12/2026) é de halteres, uma linha por empresa com o ponto do ano anterior e o do ano atual, com escala fixa de 0 a 100% do total da unidade, seleção das empresas na ordem escolhida e o saldo agregado em Demais fornecedores.

A exploração em /painel/fluxos usa o roteamento autenticado existente, agrega por unidade literal e CNPJ completo e conserva todos os fornecedores no denominador. O gráfico usa SVG local e os valores registrados de instrumentos ativos e encerrados.


## Identidade e leitura do painel — 03/12/2026

**Decisão de apresentação.** O layout PHP já compartilha o cabeçalho entre as rotas e escolhe o tema pelo cookie. A revisão usa esse ponto para a marca, ícones locais e controles de acesso e tema. A Visão geral reúne busca e acesso ao mapa e mantém cada indicador ligado à sua base de cálculo. A ilustração territorial usa a malha do projeto. O mapa de dados continua na sua própria rota.

**Menu responsivo (15/12/2026).** O layout compartilhado tem 15 destinos em quatro grupos, incluindo Alertas de contratação. Em `public/assets/css/painel.css`, acima de 1480 px a barra usa espaçamento compacto; os grupos encolhem e os itens quebram em linhas dentro de cada grupo (`ul` com `flex-wrap`), sem esconder destinos nem gerar rolagem horizontal. Abaixo de 1480 px continua o `<details>` "Menu", com os mesmos grupos; de 1480 a 1599 px os rótulos dos grupos ficam recortados visualmente e seguem no HTML para leitores de tela. Medido no Chromium em 15/12/2026: sem rolagem horizontal de 360 a 1920 px e itens em duas linhas a partir de 1480 px.

Foram comparados o agrupamento de navegação e os cartões do [Tabler (MIT)](https://github.com/tabler/tabler) com os painéis de métricas do [Grafana (AGPL-3.0)](https://github.com/grafana/grafana). Adotamos a organização por tarefa e a apresentação conjunta de valor, unidade e contexto em PHP e CSS locais. Importar os componentes exigiria Bootstrap ou a pilha de visualização do Grafana para controles que o painel já renderiza no servidor.

## Prazos críticos no painel (/painel/prazos) — 2026-12-03

**Publicado em 03/12/2026, sem migração.** `app/Prazos.php` lê `contratacao_instrumento` com `JOIN atos` e reaproveita `Contratacoes::agruparContratos` — um item por contrato ou ata (entidade + processo + tipo + número), com original e aditivos juntos e o último instrumento que trouxe `fim`. A consulta já restringe a janela de atenção no SQL: `fim` nulo, entre −90 e +90 dias, ou data invertida (`fim < assinatura`/`fim < início`). Isso evita carregar os 73 mil instrumentos do Estado inteiro em cada acesso; a medição de 03/12/2026 deu ~24 mil linhas e ~20 mil grupos na janela, contra 73 mil linhas e 58 mil grupos no acervo total.

**Recorte e pasta.** `opcoesPastas()` monta o filtro com "Todas as pastas" (padrão), "SECTI e vinculadas", "Só SECTI", as vinculadas e as pastas reconhecidas por `Empresas::pastas()`. `consulta()` resolve: `sistema` = `entidade_sistema IS NOT NULL`; `secti`/vinculada = `Acervo::ondeEntidade`; pasta estadual = `entidade_sistema IS NULL AND orgao_slug IN (slugsDaPasta)`; vazio = `entidade_sistema IS NOT NULL OR orgao_slug IN (slugsReconhecidos)`. As linhas fora da SECTI têm `entidade_sistema` canonicalizada por `Empresas::canonico(orgao_slug)` antes do agrupamento. A pública `/prazos` não mudou: continua SECTI.

**Sobre o grupo.** Calcula `servicoContinuado` (frase explícita no objeto), `obra` (`Empresas::categoriaObjeto`) e `inconsistenciaDatas` (no instrumento da vigência). O resumo separa vencidos recentes (90 dias), janelas cumulativas de 30/60/90, sem vigência, rescisão, serviços continuados, obras e datas invertidas. `selecionar()` aplica os filtros sem paginar; `filtrar()` pagina; `porMes()` conta os vencimentos por mês e faixa de urgência para o gráfico de barras empilhadas.

**PNCP, origem e cache.** `pncpInconsistentes` usa o mesmo critério de `PncpPublicacao::atraso` e monta o link pelo `numero_controle`. `fontes()` lê `Acervo::ultimaEdicao`, `empresa_receita.edicao`, `siga_extracao` e `pncp_contrato.coletado`. `Prazos::dados` usa `Interno::emCache('prazos-<pasta>-<AAAAMMDD>')`: a chave inclui o dia e a pasta; o cache do `Interno` inclui a última edição do Diário. `?atualizar=1` passa `$forcar = true`. Não há auto-refresh.

**Rota e view.** `GET /painel/prazos` em `public/painel/index.php`, depois de `/painel/contratos`; `app/Views/painel/prazos.php` renderiza no servidor, sem dependência nova, com tabela em `.tabela-rolagem`, filtros GET, gráfico SVG mensal em `.grafico-mes__rolagem` e blocos laterais de origem, serviços continuados, obras e janela. O menu de `_layout.php` ganhou "Prazos críticos". Nada aqui entra em `Empresas::PESOS` ou `PESOS_CONTRATO`.

**Provas.** `tests/provar_prazos.php` cria `doerj_prazos_teste`, aplica as migrações e cobre as regras puras, o recorte de sistema/todas/pasta, a janela, o resumo, os filtros, a ordenação, o gráfico mensal, a origem e o cache. `tests/provar_painel_http.php` cobre a rota com e sem sessão, o menu, a ausência de `style`/script inline e a ausência de erro PHP. `tests/test_manual_painel.py` confere a rota e o menu no manual. `app/dados/manual-painel.html` é regenerado com `python tools/manual_painel.py`.

## Backfill de vigência (2026-12-03)

**Implementado e aplicado em produção.** `tools/doerj_contratacoes.py` ganhou `reprocessar(conexao, aplicar, limite)`: lê as linhas de `contratacao_instrumento` com `fim IS NULL`, reexecuta `instrumentos()` sobre o `ato_corpo` já guardado e casa a linha com o instrumento relido por `ato_id`+`ordem`+título normalizado (título único como segunda opção; sem casamento, não grava). Quando acha data, atualiza só `inicio`, `fim` e `como`, e somente na linha ainda com `fim` nulo. O padrão é medição a seco; `--aplicar` grava em uma transação; `--limite` serve às provas. Rodar de novo devolve `com_data=0`, porque as linhas recuperadas deixam de ser candidatas.

**Leitura.** `tools/doerj_prazos.py` passou a aceitar rótulo exato ou começo de rótulo (`PRAZO DE VIGÊNCIA DO CONTRATO`), sem mudar a regra de duração/assinatura. A prova de carga (`tests/provar_contratacoes_carga.py`) cobre dry-run, aplicação, data esperada e idempotência; `tests/test_doerj_contratacoes.py` cobre o rótulo e o casamento.

**Resultado (03/12/2026).** 20.342 linhas com `fim` nulo; 359 com data nova; 19.981 sem data (a maioria acessório sem termo próprio); 2 sem casamento; 0 erro. A tela caiu de 16.167 para 15.877 grupos sem vigência. O backup do banco foi `<trabalho>/backups/doerj-20261203-091616.sql.gz`. O vínculo de acessórios ao contrato original não entrou nesta etapa.

## Manual do Painel de Indícios RJ (2026-11-28)

- **Fonte:** `docs/manual-painel.md` (markdown, as figuras em `public/assets/manual/*.png`). Nunca se edita o HTML.
- **Gerador:** `tools/manual_painel.py` (stdlib + `markdown`, extensões `tables` e `toc`) grava `app/dados/manual-painel.html`, que **vai no commit**: o servidor não roda Python no pedido. Acrescenta o sumário, o `target="_blank"` dos links externos, a rolagem das tabelas, `loading="lazy"` nas imagens, e recusa `style=""` (CSP). `--verificar` não grava e sai com 1 se o HTML gravado estiver desatualizado.
- **Página:** rota `GET /painel/manual` em `public/painel/index.php` (mesma proteção das outras), view `app/Views/painel/manual.php` (lê o HTML dentro de `<article class="manual">`), item "Manual" no menu de `_layout.php`; estilo em `public/assets/css/painel.css` (`.manual*`).
- **Trava:** `tests/test_manual_painel.py` (roda no `unittest discover` do CI) confere o HTML em dia, as rotas do roteador, as chaves de `PESOS` e `PESOS_CONTRATO`, a última tipologia de `docs/indicios/catalogo.yml` e os links do menu contra o markdown. O CI instala `markdown` por `requirements.txt`.

## Tomada de contas no Diário (/painel/tomada-de-contas) — 2026-11-30

**Implementado localmente.** `app/TomadasContas.php` consulta o acervo pelo índice de texto completo (a mesma peneira de `Acervo::TAC_BUSCA`, com "tomada de contas" e "tomadas de contas") e classifica cada matéria por regras de texto (`classificar`: especial, instauração, comissão, revogação ou alteração, aviso, contexto). `materias()` lê todas as linhas de uma vez (o total é pequeno, na casa das centenas) e filtra/pagina em PHP — o que mantém o filtro de categoria correto. `trecho()` extrai a janela ao redor da menção. A view `app/Views/painel/tomada-de-contas.php` lista com filtros de ano, órgão e tipo, e link para `/ato/{id}`.

**No grafo da empresa.** `TomadasContas::daEmpresa($raiz)` acha as matérias de tomada de contas cujo texto traz um CNPJ com a raiz da empresa; não valida os dígitos verificadores de propósito — é "mencionada no texto", e o link leva à publicação. `app/Views/painel/_grafo.php` ganhou o nó `tomada` (pentágono, anel direito r 250, 0–100°), e `empresa.php` passa as tomadas ao grafo e as lista em texto. Sem tomadas, o desenho é byte a byte o de antes (o teste de identidade do SVG continua valendo).

**Cruzamento pelo SEI.** `TomadasContas::empresasPorProcessos($processos)` casa os processos das matérias com `contratacao_instrumento.processo` e `licitacao_publicacao.processo` (pelos dígitos, a mesma regra de `Empresas::porProcesso`) e com `siga_contrato.processo_digitos`, devolvendo as empresas (nome/raiz/órgão). A página liga cada processo à busca `/painel/empresas?processo=…` e lista as empresas vinculadas.

## Empresas e CNPJ nas contratações — estado e desenho proposto (2026-11-24)

**Hoje.** `contratacao_instrumento.partes` (migração `024`) é texto livre de até 500 caracteres, lido do campo PARTES do extrato por `tools/doerj_contratacoes.py`, e
mistura órgão e empresa ("ESTADO DO RJ/SECTI E EMPRESA X LTDA"). `licitacao_publicacao` não tem campo de empresa, só `trecho`. Não há CNPJ em nenhuma tabela.
Medido em 2026-11-24 sobre `dados/materias-2026.jsonl`: cerca de 7.670 matérias com cara de extrato de contrato (contagem por padrão de texto, aproximada), das quais
1.485 (19%) trazem um número no formato de CNPJ. A maioria dos CNPJs terá de vir da razão social.

**Base da Receita (fora do repositório).** Os dados abertos do CNPJ ficam em `C:\projetos\dados-receita-cnpj\AAAA-MM` (edição 2026-10: Empresas, Estabelecimentos,
Sócios, Municípios, Naturezas e Qualificações, cerca de 7 GB em zip), baixados de `arquivos.receitafederal.gov.br`, compartilhamento público, pasta
`Dados/Cadastros/CNPJ/2026-10` (por WebDAV em `public.php/webdav`). A mesma pasta serve ao projeto `mapa-cti-rj`.

**Implementado.** `tools/receita_cnpj.py` (2026-11-24): recebe uma lista de CNPJs e grava, em `outputs/` (fora do Git), um CSV de estabelecimentos (matriz e filiais,
todos os campos cadastrais) e um CSV de sócios (com razão social dos sócios pessoa jurídica). Só biblioteca padrão; lê os zip em fluxo, uma passada por arquivo.

**Implementado em 2026-11-24 (fase 1).** `contratada(partes)` em `tools/doerj_contratacoes.py` lê o nome da outra parte; `campos()` em `tools/doerj_prazos.py` não deixa mais um nome em caixa alta grudar no rótulo seguinte (`INICIO_DE_ROTULO`). Ainda não grava em tabela.

**Implementado em 2026-11-24 (fases 2 e 3, local).** Migração `035-contratacao-empresa.sql` (tabela `contratacao_empresa`, chave `ato_id`+`fonte`+`ordem`, `nome_normalizado` como chave sem CNPJ, `origem_cnpj`); `empresas_licitacao()`, `cnpjs()`/`cnpj_valido()` e `empresa_instrumento()` em `tools/doerj_contratacoes.py`, gravadas pela mesma carga transacional. Itens 1 a 2 abaixo estão feitos; 3 em diante, não.

**Implementado e publicado em 2026-11-24 (fases 4 e 6).** Item 3: `tools/receita_razao.py` (local) e `tools/doerj_cnpj_razao.py` (servidor), tabela `empresa_cnpj_razao` (migração `036`), separada de `contratacao_empresa` porque a carga diária regrava a janela; CNPJ efetivo = `COALESCE(e.cnpj, r.cnpj)` na consulta. Item 5: `app/Empresas.php` (`agrupar()` puro, reaproveita `Contratacoes::agruparContratos`), `app/Views/empresas.php` e `empresa.php`; barras em HTML/CSS, mapa de calor em tabela, Gantt em SVG no servidor. Item 4 (sócios e alertas) segue pendente da DP-22.

**Proposto (não implementado).**

1. Migração `035`: tabela `contratacao_empresa` (`ato_id`, `ordem`, `papel` — contratada, adjudicatária, etc. —, `nome`, `nome_normalizado`, `cnpj` CHAR(14) NULL,
   `origem_cnpj` — texto, razão social, manual —), ligada a `contratacao_instrumento` e a `licitacao_publicacao` pelo `ato_id`, com a mesma carga transacional e
   idempotente das tabelas da `024`.
2. Extração dos nomes no próprio `doerj_contratacoes.py`, que já separa os campos do extrato; o CNPJ do texto, com validação dos dígitos verificadores.
3. Resolução pela razão social **fora do servidor**: a base da Receita não cabe na hospedagem. Roda localmente contra os zip (índice de razão social normalizada →
   CNPJ básico) e devolve um arquivo de correspondência que a carga aplica. Decisão em aberto: DP-21.
4. Dados cadastrais e sócios: tabelas próprias, área restrita, conforme a DP-22.
5. Página `/empresas` (RF-EMP-46): serviço `app/Empresas.php` e views próprias, no mesmo padrão de `app/Contratacoes.php`. A lista sai de `contratacao_empresa` agrupada
   pela chave da empresa (CNPJ quando houver; senão o nome normalizado, marcado como "sem CNPJ"). A ficha junta, pela mesma chave, instrumentos, licitações e acordos
   ligados por `ato_id`, e os outros atos que citam o nome ou o CNPJ pela busca de texto que o acervo já tem. Rota em `public/index.php` e item no menu de
   `app/Views/layout.php` (arquivos compartilhados: conferir o estado do Git antes).
   Gráficos de barras, linha do tempo, Gantt e mapa de calor em SVG gerado no servidor, como os de `/contratos`: funcionam sem JavaScript e
   levam alternativa em texto. Grafo de vínculos, Sankey e matriz com biblioteca no navegador (Cytoscape.js ou vis-network, a escolher
   comparando licença e manutenção, pelo AGENTS.md), sempre sobre uma lista em texto dos mesmos vínculos, para leitor de tela e sem JS.

## Evolução para observatório — 2026-10-23

**Arquitetura pretendida, implementação em andamento:** módulos pequenos sobre
PHP/MySQL existentes, sem substituir coleta, extração, autenticação ou API.
Cobertura consulta `edicoes` e `atos`; dossiê reúne registros de processo com
identidade exata; fomento reutiliza classificação e busca existentes. Novos
derivados curados ficam separados do texto original, com evidências e revisão.
O [roadmap](docs/roadmap-observatorio.md) distingue fases e dependências. As
descrições históricas abaixo não comprovam o estado atual de publicação.

## Créditos: adaptação e exportação — 2026-10-22

**Implementado localmente:** `Credito` consulta série, zoom e anexos; a view
`/creditos` usa tabelas e SVG. O CSV completo legado permanece disponível.
`CreditoExportacao` monta as seis tabelas a partir das
mesmas consultas; `Planilha` serializa CSV e XLSX (OOXML em ZIP, sem extensão ou
biblioteca adicional). Roteador valida tabela/formato e envia attachment.
CSS restrito à página adapta tabelas para cards; zoom mantém dados por UO em
`details`. Provas de dados, arquivo, HTTP e render integram o CI existente.
O XLSX tem células monetárias numéricas, texto explícito, campos não lidos vazios,
filtro e cabeçalho congelado. CSV usa BOM UTF-8, ponto e vírgula e decimal brasileiro.
Metadados ocupam linhas 1–3 e cabeçalho fica na linha 5 dos dois formatos.

## Diagnóstico do indicador de pessoal — 2026-10-19

**Proposta de evolução:** reutilizar `public/interno/index.php` e a autenticação
Apache/cPanel para um observatório restrito com decisões, evidências e revisões
persistidas separadamente do texto do acervo. O vínculo de cada decisão ao
órgão do cargo substitui a etiqueta única da matéria como base de contagem.
O modelo proposto consta da especificação de 2026-10-19; ainda não implementado.

**Precisa correção.** `Acervo::calcularHistoricoSecti()` conta matérias pela
classificação única `entidade_sistema = secti` e pelas formas NOMEAR/NOMEIA e
EXONERAR/EXONERA no corpo inteiro. Uma matéria de pessoal pode reunir decisões
de muitos órgãos. O Decreto 50.472/2026 está classificado como `varias` e emprega
as formas "consideram-se exonerados" e "ficam nomeados"; falha nos dois filtros.
Essa arquitetura não fornece contagem de pessoas nem demonstra estoque de cargos.
A auditoria parte dos PDFs e fichas de origem em `dados/`, compara o JSONL em
`extraido/` e registra evidências geradas em `outputs/auditoria-secti-2026/`.
Os dados nominais de pesquisa ficam fora do versionamento. Uma ampliação simples
das palavras-chave não resolve a atribuição de cada decisão ao órgão do cargo.

**Versão:** 0.1, de 2026-09-22

Este documento tem duas partes, e a ordem importa: **o que existe hoje** vem
primeiro, **o que se pretende** vem depois e está marcado como tal. Arquitetura
escrita no futuro do pretérito é a forma mais comum de um projeto mentir sobre
si mesmo.

---

### Observatório de pessoal (implementado em 2026-10-20, fases 1 e 2)

`tools/doerj_pessoal.py` lê as matérias e grava **candidatos** em `pessoal_decisao`
(`015`); `app/Pessoal.php` filtra, calcula indicadores, revisa com versão e
auditoria (`016`) e exporta CSV; a tela é `?p=pessoal` na área interna, atrás do
`REMOTE_USER` do servidor. Só decisões **conferidas** entram nos números. Detalhes
e limites em `STEPS.md`.

## Parte 1 — o que existe hoje

**No ar em `https://doerj.fanara.com.br` desde 2026-09-23 (endereço `https://doerj.rio` desde 2026-12-04)**, com 1.979 matérias
de 8 edições entre 2010 e 2026. Fora dos buscadores, como o portal da UFF.

O caminho inteiro funciona: o site do IOERJ entrega o PDF, o PDF vira texto por
matéria, o texto vira linha de banco classificada, e o portal lê o banco. Só a
coleta é automática; extração, carga e publicação ainda são chamadas na mão.

```
portal-normas-doerj/
├── .github/workflows/
│   └── download-diario.yml coleta agendada, dias úteis, janela de 3 dias
├── tools/                  o caminho do dado, cada peça com --autoteste
│   ├── doerj_download.py   IOERJ -> PDF. Só biblioteca padrão, porque roda no CI
│   ├── doerj_extrair.py    PDF -> JSONL, uma linha por matéria
│   ├── doerj_temas.py      escreve e_cti, confiança e ramos no JSONL
│   ├── doerj_carregar.py   JSONL -> banco, idempotente
│   ├── doerj_relacoes.py   acha o que altera ou revoga o quê, e a vigência
│   ├── lgpd.py             mascara CPF, RG, ID funcional e endereço de particular, na extração
│   ├── vocabulario.py      os termos, tirados do regimento e da Lei 9.809/2022
│   ├── doerj_titulares.py  quem comandou cada pasta, lido da capa da edição
│   ├── contraste.py        23 pares de cor contra a WCAG 2.1 AA
│   ├── gerar_*.py          instalador, dump e pacote de publicação
│   └── instalar-banco.sh   recarga do banco de produção, com backup datado
├── backend/db/
│   ├── 001..008-*.sql      migrações, em ordem
│   ├── instalar.sql        as oito somadas, para instalar de uma vez
│   └── provar_esquema.py   roda as consultas do portal contra dado real
├── app/                    o portal. PHP 8.3, sem framework
│   ├── bootstrap.php       config, escape, resumo() e paragrafos()
│   ├── Banco.php           PDO com prepare nativo
│   ├── Acervo.php          as consultas: panorama, busca, ficha, filtros
│   ├── provar_texto.php    prova resumo() e paragrafos()
│   └── Views/              layout, home, busca, ato, sobre, erro
├── public/                 a raiz do site no servidor
│   ├── .htaccess           HTTPS, CSP, e a recusa de indexação
│   ├── robots.txt
│   ├── index.php           o roteador
│   └── assets/             base.css com os tokens do Mapa, e a Nunito Sans
├── config/config.exemplo.php    o de verdade não entra no git
└── docs/                   publicação, categorias, árvore de termos, titulares
```

### Como o dado anda

```
IOERJ  --download-->  dados/AAAA/MM/*.pdf  (+ .json com guid e sha256)
                          |
                      extrair            mascara CPF e endereço aqui, antes de gravar
                          v
                  extraido/*.jsonl       uma linha por matéria
                          |
                       temas             e_cti, confiança, ramos, naturezas
                          v
                  extraido/*.jsonl
                          |
                      carregar
                          v
                     MySQL  -- relacoes -->  vigência recalculada
                          |
                        app/  -->  a tela
```

O PDF fica de fora do git e do banco: o portal guarda **só o texto extraído**, e
aponta para o PDF na origem, como faz o portal de normas da UFF.

### Recarga histórica

`tools/doerj_recarga.py` processa um dia por vez, guarda `ultimo_dia` em
`estado/recarga-<inicio>-<fim>.json` e retoma no dia seguinte. O downloader valida o conteúdo e classifica a saída:
0 para sucesso; 1 para falha na Parte I do Poder Executivo ou na listagem; 2 quando somente cadernos auxiliares falharam.
`Recarga.um_dia` tolera exclusivamente a saída 2 e somente quando `pdfs_da_janela` confirma uma Parte I disponível.
Nesse caso, o dia é extraído e carregado, e o incidente entra no estado com dia, etapa, código de saída e detalhe.
Saída 1, qualquer código desconhecido e saída 2 sem Parte I continuam abortando: uma Parte I válida não mascara a falha
de outra. Os incidentes sobrevivem à retomada. Dia sem edição e download bem-sucedido continuam casos normais. O cron
diário não foi alterado e continua rejeitando todo código diferente de zero. A regressão está em
`tests/test_doerj_recarga.py`; a integração das janelas mensais permanece em `tests/provar_recarga_janela.py`.
A revisão independente e os portões de publicação estão em `docs/revisao-recarga-historica.md`.

**Retomada segura do patch candidato `f8a1fd1` (21/12/2026, local, não publicada).** A recarga passou a usar diretórios
temporários novos por tentativa (`Recarga.um_dia`), conferir a ficha e o conteúdo da Parte I recém-baixada e apagar os
temporários ao fim. `Recarga.retomar` valida o estado e interrompe diante de arquivo inválido; `marcar` grava em
temporário com `fsync` e troca atômica, preservando incidentes e o progresso do checkpoint legado. O controle de mês
inclui `derivados` no estado e refaz os derivados do mês que terminou sem essa marcação antes de seguir.
`Ioerj` ganhou `listagem_estrita` e `sem_edicao_confirmada`: no modo histórico, vazio ou link parcial não é ausência,
tipo HTTP é comparado sem caixa e a ausência exige a página esperada mais `doerj_calendario.sem_edicao_confirmada`
com SHA-256 da cópia e cobertura de todos os dias. Os defaults do caminho diário continuam não estritos; o cron não
foi alterado. A prova está em `tests/test_doerj_recarga.py`; os portões de produção e os limites conhecidos estão em
`docs/recarga-retomada-segura.md`. O trabalho independente da trava de GUID foi produzido no worktree
`t26-bloqueio-guid` e integrado localmente no worktree `t26-integracao-recarga` (branch
`integracao/t26-recarga-guid`).

**Trava de GUID no reprocessamento histórico (21/12/2026, integrada localmente, ainda não publicada).** Na integração,
o carregador é chamado por `Recarga.um_dia()` com `--trava-guid-oficial` depois de extrair/classificar os JSONLs dos
diretórios temporários da tentativa; o cron diário continua chamando o mesmo script sem a opção. Com a trava, todos os
JSONLs não vazios do lote precisam de ficha lateral `.json` com GUID oficial, os registros de cada arquivo precisam
declarar a mesma data/caderno/sequência e os pares GUID × sequência não podem colidir entre si. Antes de qualquer
escrita, o carregador também compara o lote com todas as linhas já cadastradas de cada `(data_pub, caderno_slug)`:
elas precisam ter GUID oficial e o mesmo par GUID × sequência; sequência nova só entra se o GUID não pertencer a outra
edição. No caminho autorizado, o `UPDATE` de `edicoes` não atribui `guid`, de modo que o valor existente permanece.
Conflito devolve código 1 antes de `UPDATE`/`INSERT`/`REPLACE`/`extraido_em`; a recarga não avança `ultimo_dia` nem
marca derivados, e os diretórios temporários da tentativa são removidos pelo contexto. Resíduos de tentativas antigas
não são reutilizados para validar ou carregar. Não há migração nem mudança de esquema. Provas em
`tests/test_doerj_recarga.py`, `tests/test_doerj_recarga_guid.py` e `tests/test_doerj_recarga_integrada.py` (fluxo
completo em MySQL descartável); decisão em
`docs/superpowers/specs/2026-12-21-trava-guid-recarga-design.md`.

**Trava do intervalo e transação única por dia (21/12/2026, local, ainda não publicada).** `Recarga.tudo()` mantém
`recarga.lock` durante toda a execução — estado, dias, derivados, prazos e créditos — usando `msvcrt.locking` no
Windows e `fcntl.flock` no POSIX. Outra recarga histórica na mesma pasta recebe `RecargaEmAndamento` antes de tocar
estado ou banco (o CLI devolve 75). `com_trava()` continua usando o `cron.lock` somente por dia/etapa e
`tools/doerj_cron.py` não foi alterado. No carregador histórico, `carregar_historico()` abre uma conexão, verifica
todo o lote com `SELECT … FOR UPDATE` nas linhas existentes e grava todos os JSONLs pelo mesmo cursor na mesma
transação, com um único `commit`; qualquer exceção faz `rollback` do dia inteiro. O caminho diário sem a opção
continua arquivo a arquivo, e `conferir_lote_historico()` fica apenas como diagnóstico somente leitura. As provas
estão em `tests/test_doerj_recarga.py`, `tests/test_doerj_recarga_guid.py` e
`tests/test_doerj_recarga_integrada.py`; decisão em
`docs/superpowers/specs/2026-12-21-recarga-trava-transacao-design.md`.

**Lotes por mês e reversão (22/12/2026, não publicada).** `tools/doerj_lote.py` guarda as linhas do mês em `edicoes`,
`atos` e nas dez tabelas filhas que a recarga e os derivados escrevem, e depois a impressão de cada ato. `reverter`
trabalha por ato: devolve o que ainda está como a recarga deixou e preserva o ato inteiro se alguma linha mudou depois
ou foi conferida por pessoa. Status é recalculado; prazos são refeitos por `doerj_prazos.py`. As imagens contêm texto
de atos, ficam em `recarga/lotes` na pasta de trabalho (modo 600) e não vão ao repositório.

### O que se sabe da origem

Detalhado no [CLAUDE.md](CLAUDE.md). O resumo de arquitetura:

O IOERJ serve o Diário em três passos: a data vira base64, a listagem devolve um
token em base64 triplo, e a chave do PDF é o GUID com uma letra enfiada na
posição 12. O detalhe está no `CLAUDE.md` e no cabeçalho do downloader.

O endpoint aceita chave inválida em silêncio: responde 200 com corpo vazio.
Isso não é detalhe de implementação, é restrição de arquitetura. **A camada de
coleta precisa validar conteúdo, e não transporte.** Quem desenhar essa camada
confiando no protocolo desenha errado.

---

## Parte 2 — arquitetura pretendida

Quatro etapas, cada uma podendo parar sem derrubar as outras. É a diferença
entre "o site caiu" e "o site está com dois dias de atraso na coleta".

```
  IOERJ
    │  HTTP, uma requisição por vez
    ▼
┌─────────────┐
│  Coleta     │  tools/     PDF do dia, íntegro
└─────────────┘
    │
    ▼
┌─────────────┐
│ Extração    │  tools/     texto e atos individuais
└─────────────┘
    │
    ▼
┌─────────────┐
│ Banco + API │  backend/   busca e consulta
└─────────────┘
    │
    ▼
┌─────────────┐
│ Interface   │  src/       o portal
└─────────────┘
```

### Coleta

Python, disparada por agendamento. Guarda o PDF original sem tocar em nada:
ele é a prova. Qualquer dúvida sobre o que foi extraído se resolve voltando
ao arquivo de origem, e um PDF "melhorado" na entrada apaga essa possibilidade.

### Automação de produção — implementada

Um cron da HostGator executa, às 09:15 de Brasília em dias úteis, a janela dos
três dias anteriores fora do document root. O relógio do host foi conferido em
UTC-03:00 antes da ativação:

    PATH=/usr/local/bin:/usr/bin:/bin TZ=America/Sao_Paulo <trabalho>/venv/bin/python
      <raiz>/tools/doerj_cron.py
      --raiz <raiz> --trabalho <trabalho>

O orquestrador adquire trava exclusiva, baixa, extrai, classifica, cria backup
gzip antes de carregar, recalcula relações e prazos e grava contagens/estado.
Dados temporários, backups, logs e estado ficam em doerj-var, com permissão
700; a credencial fica somente em config/config.php (600) e não aparece no
comando. A implementação e sua prova manual estão registradas em
docs/publicacao.md.

### Extração

Separada da coleta de propósito. Quando a regra de identificação de atos
melhorar, e ela vai melhorar várias vezes, o reprocessamento roda em cima dos
PDFs que já estão aqui. Se as duas etapas estivessem juntas, cada ajuste de
regex custaria uma nova visita ao site do Estado.

A separação em matérias é mecânica, não adivinhada: **o próprio IOERJ fecha cada
matéria com um `Id:`**. O que é deduzido daí para frente — tipo, número, ementa —
vai marcado como deduzido. Ver a Fase 4 do `STEPS.md`.

Na leitura em três colunas, a ordenação normal é geométrica. Há uma exceção medida:
quando um bloco da terceira coluna contém `Id:` e, depois dele na ordem do PDF, há
conteúdo abaixo nas colunas 0 ou 1 e outro marcador nessas colunas, a matéria anterior
já terminou e uma nova rodada começou. Nesse caso o prefixo, até o primeiro marcador,
é ordenado geometricamente e o sufixo preserva a ordem do emissor. A condição exige os
dois sinais para não reordenar páginas comuns nem matérias ainda incompletas. A prova
real é 23/05/2024: três atos mantêm seus próprios IDs e textos, sem perda dos 241
identificadores da edição.

A saída é JSONL, e não `INSERT`. Texto extraído é material de trabalho: vai ser
refeito muitas vezes, e arquivo intermediário deixa conferir o resultado antes
de qualquer coisa tocar dado publicado.

### OCR: duas ferramentas, com papéis diferentes

Alguns anexos de crédito vêm no PDF como **figura** (sem texto): decreto 50.467, 10/09/2026, páginas 1 e 2. Há duas ferramentas de OCR nesta máquina de trabalho (a
do usuário, local; **nenhuma roda no servidor**):

| Ferramenta | Papel | Como entra no processo |
|---|---|---|
| **RapidOCR** (`pip install rapidocr-onnxruntime`), usado por `tools/doerj_creditos_ocr.py` | **Principal.** Roda em script, é reproduzível, devolve as palavras com posição e entra no leitor de anexos (`doerj_creditos.py --ocr`). | Linha lida por OCR é marcada em `credito_linha.leitura` (`ocr` / `ocr_corrigida`, migração 023). O anexo só vale se a soma de todas as linhas bater, ao centavo, com os totais impressos em texto. |
| **Stirling PDF** (app de desktop, instalado em `C:\Program Files\Stirling PDF`, jar `stirling-pdf-3.2.1`, instalado pelo usuário em 2026-10-23) | **Auxiliar.** Segunda opinião e conferência manual: transformar um PDF só de imagem em PDF pesquisável, comparar com a leitura do RapidOCR, ajudar a olhar uma página duvidosa. Não está ligado ao pipeline. | O que sair dele vale como **dica**, nunca como dado: se for usado para carregar valor, passa pela mesma prova (a soma tem de fechar). |

Verificado nesta máquina: a pasta, o executável e o nome do jar existem.

Verificado na documentação oficial (github.com/Stirling-Tools/stirling-pdf e docs.stirlingpdf.com, lidas em 2026-10-23): o app de desktop "funciona offline"; o OCR tem três modos
(**Auto**, que pula páginas que já têm texto; **Force**, que refaz todas; **Strict**, que aborta se achar texto) e opções de endireitar a página, limpar a entrada, limpar a saída
e gerar um `.txt` com o texto reconhecido; a escolha de idiomas é obrigatória (pelo menos um; em servidor, idioma que falta depende do administrador). O servidor de Docker usa a
porta 8080 no exemplo do README. **A documentação não diz:** qual motor de OCR é (não nomeia Tesseract nem outro), nem se o app de desktop abre API local ou em qual porta.
**Atenção, privacidade:** as páginas de modos de conexão dizem que no modo **Local Only** "ferramentas que precisam de servidor ficam bloqueadas" e que no modo **Stirling Cloud** a
ferramenta roda "no seu computador quando possível, senão na nuvem do Stirling". Antes de usar o OCR com PDF do Diário, confirmar qual modo está ativo; **não mandar PDF para a
nuvem do Stirling sem o aval do usuário**. Ainda **não testei** o app aqui: quem for usá-lo registra o modo, o idioma escolhido e o resultado.


### Banco e API

Esquema em `backend/db/`, aplicado na ordem do nome do arquivo. Decalcado do
Portal de Normas e Atos da UFF. Quatro tabelas:

| Tabela | Guarda | Equivale na UFF a |
|---|---|---|
| `edicoes` | um caderno do Diário, de um dia, com o endereço do PDF | `boletins` |
| `atos` | cada norma, com tipo, número, data, órgão e ementa | `atos` |
| `ato_corpo` | o texto inteiro, à parte | `ato_corpo` |
| `ato_relacoes` | o que altera ou revoga o quê | `ato_relacoes` |

Onde o DOERJ é diferente, a modelagem diverge: `boletins` virou `edicoes` porque
o mesmo dia tem vários cadernos e às vezes edição extra; `sigla` de unidade da
UFF virou `orgao` mais `orgao_slug`, porque a mesma secretaria muda de grafia ao
longo dos anos; e o bloco de campos do SEI não existe aqui.

### Interface

Mesma linha do Mapa de CT&I: sem bundler, sem framework pesado, servindo bem em
telefone modesto e conexão ruim. Um portal de normas que só abre em desktop
rápido exclui exatamente quem mais precisa dele.

---

## Decisões já tomadas

| # | Decisão | Motivo |
|---|---|---|
| AD-01 | Coleta separada de extração | reprocessar sem voltar ao site |
| AD-02 | PDF original preservado sem alteração | é a prova |
| AD-03 | Validação por conteúdo, nunca por status HTTP | o endpoint mente |
| AD-04 | PDF fora do git | ~80 páginas por dia |
| AD-05 | Python na coleta e na extração | é onde vivem as bibliotecas de PDF |
| AD-10 | Coleta sem dependência externa | roda em qualquer Python 3, sem `pip install`, e não quebra quando uma biblioteca muda |
| AD-11 | O token vem da listagem, não é remontado | o timestamp embutido é regra do IOERJ, que pode mudar amanhã |
| AD-12 | A automação roda no GitHub Actions | provado em 2026-09-22. Cron na hospedagem e runner próprio ficam como saída se o IOERJ passar a recusar endereço estrangeiro |
| AD-13 | O PDF não é guardado. Ficam o texto e o endereço na origem | a chave do IOERJ é permanente, provado com a edição de 2010. Derruba o custo de GB por ano para MB |
| AD-14 | MySQL, com `FULLTEXT` | é o que a hospedagem tem e o que o portal da UFF usa. Busca embutida sem serviço de índice à parte |
| AD-15 | Modelagem decalcada da UFF | quem cuida dos dois portais não aprende duas modelagens |
| AD-16 | A matéria é separada pelo `Id:` do IOERJ | é marcador da origem, não heurística nossa. E serve de chave natural para reimportar |
| AD-17 | A extração escreve JSONL, não SQL | dá para conferir antes de tocar em dado publicado |
| AD-18 | O que não é reconhecido é guardado, não descartado | decidir o que entra no portal é da DP-05, não do extrator |
| AD-19 | PyMySQL no que escreve no banco | consulta parametrizada. Montar SQL com texto de PDF é onde mora esse tipo de bug |
| AD-20 | Relação só entra quando o ato **declara** que a faz | voz passiva e oração adjetiva descrevem, não agem. Inventar revogação falsa custa mais que perder uma verdadeira |
| AD-21 | Revogação de artigo é `parcial = 1` | revogar o art. 2º não revoga a norma. Só `parcial = 0` derruba o status do alvo |
| AD-22 | Identidade visual decalcada do Mapa de CT&I | dois produtos da mesma secretaria. Quem usa um reconhece o outro sem ler o cabeçalho |
| AD-23 | Sem modo escuro | o Mapa é claro. Inventar aqui um modo que lá não existe faria os dois parecerem coisas diferentes |
| AD-24 | Fonte servida por este site, nunca por CDN | CDN entrega o endereço de rede de cada visitante a um terceiro, e num acervo que as pessoas consultam sobre si isso pesa mais |
| AD-25 | Novas edições podem ser publicadas automaticamente, sem revisão humana prévia | decidido em 2026-09-24; campos inferidos continuam marcados como automáticos |
| AD-26 | O cron principal roda na HostGator | Python 3.9, PyMuPDF, PyMySQL, MySQL e mysqldump foram comprovados no servidor; o fallback para Actions + SSH permanece apenas contingência |
| AD-27 | A grafia do processo é resolvida na consulta (`Acervo::processo`), não no dado | vale para o acervo já carregado, sem coluna, índice nem recarga. As grafias viram frases alternativas no `FULLTEXT`, que peneira, e um `REGEXP` confirma os algarismos só nas candidatas. Alternativa não adotada: coluna `processo_digitos` em `atos`; exige migração e preenchimento, e só acharia o primeiro processo de cada ato |

### Votos do TCE-RJ (11/12/2026)

Fonte nova: Pesquisa Textual do TCE-RJ, base de votos (`docs/tcerj-pesquisa-textual.md`). Tabelas `tcerj_consulta` (uma linha por raiz: quando, total, ok/erro) e `tcerj_voto` (migração 055). `tools/doerj_tcerj.py` roda no cron depois da CGU, em lotes de 600 raízes (nunca consultadas primeiro), 2 s entre chamadas; a ficha (`Empresas::votosTcerj`) e o painel mostram o resultado, fora do score.

- **AD-TCE: busca pela raiz do CNPJ, um pedido por empresa, em lotes.** Alternativa descartada: garimpar os votos por termos de medida ("abstenha-se", "tomada de contas") e depois casar a empresa, que depende de o CNPJ cair no trecho e perde votos. O GitHub não tem coletor do TCE-RJ; o padrão de pausa fixa entre chamadas segue o do juscraper (TJRJ). Erro mantém os votos anteriores; a varredura inicial (~14,7 mil raízes) leva ~25 dias a 600/dia.

**Estado em 12/12/2026 (P0, commit b850241):** a consulta tem quatro desfechos (`ok` troca os votos da raiz; `parcial` faz upsert por `(raiz, guid)` sem apagar; `erro` e resposta inconsistente mantêm os votos; `vazio`). A fila põe as raízes com erro logo depois das nunca consultadas. O classificador lê na janela da empresa e devolve uma das medidas `pagamento`, `debito`, `citacao`, `multa`, `autora`, `mencao`. A negação e o afastamento hoje viram `mencao`: é provisório, até a fase 1 separar medida de resultado. A cobertura da coleta (migração 056) guarda em `tcerj_consulta` a última consulta válida (`ultima_ok_em`), os documentos da raiz antes e depois dela e os descartes por formato e por falta de CNPJ no recorte, e cada voto registra a `versao_classificador`; o painel `/painel/tcerj` lê isso sem alterar nada.

**Limite medido em 12/12/2026:** a API devolve no campo `texto` um recorte de ~1.300 caracteres em volta do termo buscado, não o documento. Em três raízes testadas, nenhum recorte trazia número SEI ou E-xx. Ligar um voto a um contrato do Diário (`atos.processo`) exige o PDF.

- **AD-TCE-2 (12/12/2026): medida, resultado e papel em colunas separadas.** `tcerj_voto` ganha `resultado` (`pedido`, `proposta`, `aplicacao`, `manutencao`, `reducao`, `afastamento`, `indeterminado`), `papel` (`destinataria`, `autora`, `recorrente`, `consorciada`, `mencionada`) e `versao_classificador`, por migração nova, sem reescrever `medida`. Alternativa descartada: uma medida `afastada`, que apagaria qual medida foi afastada e erraria no sentido inverso ('indeferir o pedido de afastamento' é manutenção). O padrão é `indeterminado`. Se o RF-TCE-8 mostrar que o PDF resolve o resultado com confiança, as colunas passam a ser preenchidas pela leitura do dispositivo, e o recorte só serve de triagem.
- **AD-TCE-3: agrupar por processo na apresentação, não na gravação.** Cada documento (GUID) continua uma linha. `sem_repeticao`, que hoje descarta o documento mais antigo com o mesmo trecho no mesmo processo, é revisto na fase 1: a deduplicação passa para a tela, porque o mesmo trecho em outra data pode ser outro ato (o parecer chama isso de memória processual). Uma revogação não propaga estado para os documentos anteriores.
- **AD-TCE-4: linha do tempo com tipo de data e nível de vínculo.** Cada evento de `Empresas::linhaDoTempo` ganha `tipo_data` (`assinatura`, `publicacao`, `sessao`, `documento`, `vigencia_inicio`, `vigencia_fim`, `efeitos`) e `vinculo` (`mesma_empresa` < `mesmo_processo` < `contrato_confirmado`). Sem os PDFs, os documentos do TCE-RJ ficam em `mesma_empresa`; `mesmo_processo` exige número comum; `contrato_confirmado` exige o número do instrumento no documento. Filtros por parâmetros GET tratados no servidor (a página continua legível sem JS). Os eventos do TCE-RJ entram só com `$restrito = true` (painel).
- **AD-TCE-5 (fase 1b, antecipada pelo AD-TCE-7): coleta e processamento uma vez por documento.** Proposta evolutiva, decidida depois do RF-TCE-8: `tcerj_documento` (GUID, metadados, hash do PDF, versão do extrator), `tcerj_documento_empresa` (documento × raiz, com o papel), `tcerj_evento` (medida, resultado e trecho que os sustenta, por empresa), `tcerj_referencia` (SEI, contrato, outros processos) e `tcerj_consulta` (controle da coleta, como hoje). Ganhos: um download por documento, reclassificação sem novo download, menor carga sobre o servidor do Tribunal, relações entre empresas do mesmo documento. O PDF é lido em memória ou em arquivo temporário e descartado; ficam só os campos extraídos, com CPF mascarado. Nenhuma migração estrutural antes do experimento.
- **AD-TCE-6: validação fora do banco de produção.** `tools/tcerj_amostra.py` sorteia de uma exportação (semente registrada) e gera duas planilhas: a de conferência, sem `medida` nem `resultado`, e o gabarito. As planilhas ficam em `docs/validacao-tcerj/` sem trecho com CPF: o trecho já sai mascarado da coleta.
- **AD-TCE-7 (12/12/2026): o experimento dos PDFs decide onde investir no classificador.** Se o PDF trouxer com confiança o dispositivo, os destinatários e os identificadores contratuais, o classificador do recorte para de ser aperfeiçoado e vira só triagem (o que baixar primeiro); o RF-TCE-5 passa a ser implementado sobre o documento inteiro. Se não trouxer, o RF-TCE-5 segue no recorte, com `indeterminado` como padrão. Por isso a fase 1 começa pelo experimento, pela linha do tempo e pela validação, que não dependem dessa escolha.
  **Decidido em 12/12/2026 (`docs/tcerj-pdfs-experimento.md`): documento inteiro.** A leitura integral mudou 10 de 20 classificações; o PDF trouxe dispositivo, papel e resultado em 20 de 20, sem OCR. O recorte fica como triagem, com uma única correção (RF-TCE-12: prorrogação de prazo vira menção). Texto de PDF só é gravado com CPF mascarado: 6 dos 20 traziam CPF completo. A forma de ler o dispositivo (regra melhorada ou modelo de linguagem) se decide medindo a regra nos mesmos 20; modelo pago volta ao usuário.
- **AD-TCE-8 (12/12/2026, decisão do usuário): modelo de linguagem só no dispositivo.** A regra localiza o dispositivo (20/20, última âncora); um modelo da Anthropic, chamado pelo SDK oficial `anthropic` com saída estruturada (`output_config.format`, esquema fechado de papel, medida, resultado, destinatário e trecho), lê medida, resultado e papel. Entram só o dispositivo, já com CPF mascarado, e o trecho em que a empresa aparece; o PDF e o texto completo não saem do servidor. Reprodutibilidade: modelo e versão do prompt gravados junto com `versao_classificador`, e a resposta bruta guardada por documento. Nada muda o score. Credencial só no servidor (variável de ambiente ou configuração fora do git), nunca no repositório. Modelo escolhido na validação dos 20 (12/12/2026): **Claude Opus 5.5** (`claude-opus-5-5`), o único que acertou o resultado (14/14; Sonnet 9, Haiku 8), com cerca de US$ 0,02 por documento. O prompt v2 (definições de citação, comunicação, débito e pagamento) entra no repositório junto com o código. Volume medido em 12/12/2026: 3 de 100 empresas sorteadas têm documento (1 cada); a leitura completa deve custar na ordem de US$ 10 (teto provável de US$ 30), então chamada síncrona basta, sem API de lotes.
- **AD-TCE-9 (12/12/2026): esquema da leitura.** Migração nova (lupalegal 060, portal 063), três tabelas. `tcerj_documento` guarda, uma linha por GUID: processo, sha256 do PDF, páginas, caracteres, posição e texto mascarado do dispositivo, versão do extrator e estado (`ok`, `erro_pdf`, `sem_dispositivo`, `dispositivo_longo`). `tcerj_leitura` guarda, uma linha por GUID × raiz × versão do prompt: modelo, estado (`ok`, `recusa`, `erro_modelo`), papel, confiança, resposta bruta e tokens. `tcerj_evento` guarda uma linha por medida da leitura: medida, resultado, destinatário e trecho. Código em `tools/doerj_tcerj_dispositivo.py`, separado da busca (`doerj_tcerj.py`), com Python 3.9 (servidor), PyMuPDF e `anthropic` já no ambiente do servidor. A credencial vem de `ANTHROPIC_API_KEY` no ambiente do servidor; sem ela, o programa avisa e sai com código 0. Ainda não entra no cron: a primeira execução é manual, com teto de chamadas. A recusa do modelo (`stop_reason` refusal) vira estado `recusa`, sem modelo de reserva.

## Decisões adiadas

| # | Decisão | Quando decidir |
|---|---|---|



# Contratos e licitações — implementado localmente (23/10/2026)

`ato_prazo` continua alimentando Prazos. O novo extrator `tools/doerj_contratacoes.py` deriva `contratacao_instrumento` e `licitacao_publicacao` (migração 024), preserva contratos sem prazo e identifica fase/modalidade nas decisões de compras. Não altera o leitor legado; ao reaproveitá-lo, retira do objeto intervalos que não declaram vigência/prorrogação, para não usar período de reajuste como fim do contrato. O cron recarrega a janela de publicações de forma transacional; falha de insert reverte a exclusão dos derivados antigos.

`app/Contratacoes.php` agrupa contratos por entidade+SEI+número e licitações por entidade+SEI. Sem número/processo não une registros por semelhança. Mantém fonte própria da última vigência lida, filtra antes de paginar e distingue publicações de processos. Duas views e parciais de filtros/gráfico/paginação seguem o design de Prazos, com SVG calculado no servidor e tabela alternativa. Testes novos cobrem extração, carga MySQL, consultas e HTTP; integrados ao CI. A implantação exige migração e carga inicial completa; ainda não aplicada em produção.



## Pessoal no Diário (/pessoal)

Rota em `public/index.php` (data validada com `createFromFormat('!Y-m-d')`; inválida vira `Acervo::ultimaEdicao()`), view `app/Views/pessoal.php`, consultas em
`Acervo`. Regra única em `Acervo::PESSOAL_DO_SISTEMA`: entidade do sistema com natureza `pessoal`, ou linha em `ato_entidade_cargo`. `pessoalDoDia()` traz as matérias
da data e, à parte, as de pessoal sem entidade que citam a SECTI (`LIKE` na colação sem acento); `pessoalPorEntidade()` põe cada matéria em toda entidade de que trata
(subsecretaria vira `secti`); `pessoalPorEdicao()` conta as últimas edições de `edicoes`, uma vez por matéria. Sem cache: uma data é poucas centenas de linhas pelo
índice de `data_pub`.

## Radar de TAC

`Tacs::materias()` busca no banco (`Acervo::CTI_SQL` + `MATCH ... Acervo::TAC_BUSCA`) e aplica a curadoria versionada `app/dados/tac_curadoria.csv` (`ato;classe;entidade;tac;motivo`, classes `parte`, `cumprimento`, `norma`, `fora`). `Tacs::grupos()` junta por TAC; `Tacs::posicao()` dá posição determinística (crc32). `app/Views/tac.php` desenha o SVG sem biblioteca; animações respeitam `prefers-reduced-motion`. A rota é `/tac` porque `/radar*` redireciona para o radar de PLs.

## Portal genérico e seção SECTI — 2026-12-04

**Roteamento.** `public/index.php` calcula `$secti` (o caminho começa por `Acervo::SECAO_SECTI . '/'`) e `$rota` (o caminho sem o prefixo); as quatro consultas genéricas respondem nos dois lugares com as mesmas views, que recebem `$base` (o caminho atual) e `$secti`. Acordos, créditos, TAC e pessoal só respondem com `$secti`; os endereços antigos viram 301 direto ao novo. O prefixo mora em `Acervo::SECAO_SECTI` (`/transparencia/secti`); outras pastas seguirão o padrão `/transparencia/{pasta}`.

**Recorte.** `Empresas::recorteValido($r, $secti)` e `Empresas::recortePadrao($secti)` são o ponto comum de `Contratacoes::filtros`, `Empresas::filtros` e do `/prazos` público; `Empresas::ondePasta` (agora pública) filtra a pasta pelo grupo de grafias de `orgao_slug`; `Contratacoes::opcoesRecorte($secti)` monta o filtro de órgão (usa `Empresas::pastasReconhecidas`, a lista de `Prazos::opcoesPastas`). `Interno::prazos` aceita `governo` e `pasta:slug`; a regra "a SECTI é parte" vale só para matéria com `entidade_sistema`. Fora da SECTI o órgão do contrato é a pasta canônica (`Empresas::canonico`), mostrada por `Empresas::rotuloOrgao`.

**Contratos em escala.** `Contratacoes::contratos` não agrupa linhas completas: lê em lotes (`Contratacoes::$lote`, 5.000) por `id`, mantém um resumo por contrato (ids, último instrumento, vigência lida, situação), filtra/ordena/pagina o resumo e consulta o histórico completo só da página, que passa por `agruparContratos`. `chaveGrupo` e `situacaoDe` são compartilhadas com `agruparContratos`, e a prova compara os dois caminhos.

**Layout.** O menu tem os grupos Compras, Orçamento (PLOA), Diário Oficial e Pasta (um item, SECTI, que leva à página inicial da seção, onde estão os cartões dos módulos); o item ativo é o de endereço mais longo que é o caminho ou o pai dele, então SECTI fica marcado em toda subpágina. A trilha usa o grupo desse item e, nas subpáginas da seção, acrescenta o link para SECTI.

**PLOA.** `app/Ploa.php` lê `app/dados/ploa-AAAA.json` (gerado por `tools/ploa_extrair.py` a partir do PDF do PLOA; o padrão estrito do nome exclui `ploa-AAAA-secti.json`) e oferece anos, órgão por código, série entre anos, agrupamento por poder e formatação. Não há banco nem migração. `ploa-AAAA-secti.json` guarda os valores conferidos à mão da função 19 e do mínimo da FAPERJ. `ploa-AAAA-etapas.json` (versionado pelo campo `versao`) guarda os totais do Estado em cada etapa (`proposta`, `aprovada` e, no futuro, `sancionada`), com fontes; `Ploa::etapas` recusa total que não fecha e só aceita `orgaos` (mesmo esquema da proposta, por código) se a soma bate com a despesa e com as UOs. A tela é `_ploa_etapas.php`. A série entre anos vem de `Ploa::serieOrgaos` e `Ploa::serieUos` (por `Ploa::montarSerie`, com o critério `Ploa::mesmoNome` para mostrar o nome antigo) e é desenhada por `Ploa::colunas` e `_ploa_serie_tabela.php`. As views `ploa.php` e `secti_ploa.php` desenham barras em SVG (`Ploa::barra`, `_ploa_barras.php`, `_ploa_comparativo.php`), porque a CSP não deixa `style=""`; as barras são decorativas e o valor vem em texto ao lado. A view recebe o ano em `$projeto` (e não `$dados`, que `ver()` já usa como parâmetro e `extract(EXTR_SKIP)` não sobrescreve).

## Lupa Legal (lupalegal.rio) — 2026-12-07

O painel por link tem domínio próprio, mas não código nem banco próprios (ao contrário do radar): depende das mesmas classes de empresas, contratos e acervo. O domínio adicional aponta para a mesma `public/`; o `.htaccess` manda tudo do host `lupalegal.rio` (menos `/assets/`, `/painel/`, `/.well-known/`) para `public/painel/index.php`, que serve a home em `/` e 404 no resto. A chave `painel_url` do `config.php` liga o 301 do painel em qualquer outro host e o endereço dos links gerados em `/interno`. Os endereços mantêm o prefixo `/painel/` (tirá-lo mudaria 162 caminhos em 27 arquivos). A home é página própria (não usa `_layout.php`), sem banco, com `lupa.css`/`lupa.js`; o JS só melhora (palco de rolagem), e sem JS/CSS a página lê inteira. Até o domínio próprio ir ao ar, a mesma home responde em `doerj.rio/painel/` (08/12/2026): GET `/painel/` **sem** cookie de sessão mostra `painel/entrada` (200); sessão que existia e venceu ou foi revogada continua no 403, e todas as outras rotas sem sessão também.

## Receita e benefícios — 15/12/2026

AD-BEN-6 (P1) — a extração usa a edição completa de outubro de 2026. Os dois importadores substituem quatro tabelas em transações separadas. Conferir cobertura e garantir reversão antes da troca. Arquivos pessoais permanecem fora do Git.

AD-BEN-7 (P1) — a carga periódica dos benefícios roda no `doerj_cron.py` depois da confirmação de CNPJ, via `tools/doerj_beneficios.py --trabalho ...`: baixa e carrega SEFAZ-RJ e CODIN; se uma fonte falha, avisa, mantém os dados anteriores e não derruba o cron. A CODIN está agendada; a SEFAZ-RJ devolve desafio de navegador no servidor e depende de execução local com `--navegador`. O carregador local (`receita_vinculos.py`) e o `doerj_vinculos.py` mascararam CPF na razão social (211 ocorrências na carga de 15/12/2026). A carga local gerou 22.792 empresas com matriz, 6.957 vínculos e 11.518 detalhes, e foi enviada em 15/12/2026: `empresa_receita`/`empresa_vinculo`/`empresa_vinculo_detalhe` com esses totais, edição 2026-10; os 1.706 raízes de benefício estão no cadastro. A ficha restrita da raiz 00074569 (só de benefício) abriu 200 com a seção, o nó no grafo e o nó no JSON; o acesso temporário foi revogado. O SSH da HostGator ficou bloqueado por algumas horas após várias conexões e voltou às 12:24.

## Inexigibilidade em série — 15/12/2026

AD-INX-1 — contexto, não fator. O sinal pega 3 dos 4 casos de sobrepreço da ação coordenada da CGE (Empresa A, Empresa B, Empresa E), mas foi
escolhido olhando a Empresa A, e o rótulo disponível no Diário (apuração posterior citando o CNPJ) mostrou-se sujo demais para medir
precisão: dos 7 positivos da série, 5 eram ruído. Por isso entra como alerta para leitura humana (36 fornecedores em 15/12/2026), sem
peso. Virar fator exige rótulo melhor (lista de processos da ação coordenada) ou leitura da lista.

AD-INX-2 — a janela é calculada sobre `siga_contrato` (`tipo_aquisicao LIKE '%nexigib%'`, `sigaValido`), por função pura que recebe os
contratos (unidade, data, valor) e devolve a melhor janela (mais unidades, depois mais valor). A lista reaproveita o cache da área
interna (`Interno::emCache`) com a mesma versão do score, e o bloco da ficha reaproveita `Empresas::inexigibilidades`.

AD-INX-3 — o sinal de CNAE é "ramo só no secundário", não "CNAE incompatível": medido em 15/12/2026, o incompatível com secundários
não marca nenhum dos três casos e marca 29 pares quase todos de ruído; o "só secundário" marca os três em 102 pares. Classificação do
objeto por padrão de texto, com divisões CNAE compatíveis por categoria tiradas da distribuição observada no próprio SIGA. Contexto, sem
peso, pelo mesmo motivo de AD-INX-1. A tabela de CNAEs é só de pessoa jurídica (nenhum dado pessoal).

AD-PU-1 — quantidade, unidade e valor do despacho ficam em três colunas novas de `licitacao_publicacao` (migração 066), preenchidas
pelo leitor de contratações só para dispensa e inexigibilidade e recalculadas no reprocessamento; o alerta é calculado no painel, em
cache, como os da AD-INX-1. O SIGA não serve para isso: guarda o valor, não a quantidade. A extração é por padrão de texto e prefere
abster-se a errar: na dúvida, a quantidade fica vazia. Limite conhecido: despacho com quebra de página no meio do objeto (Empresa B/SERGB
ago/2024) não é lido, e o extrato do contrato ainda não é usado.

AD-PU-2 — fonte do preço por unidade, em ordem: itens do SIGA, despacho do Diário, extrato do Diário; o mesmo contrato conta uma vez,
pela primeira fonte que o tiver. O PNCP foi consultado em 15/12/2026 (itens e resultados das compras, API pública) e deu os mesmos
números do SIGA, ao centavo, nos sete contratos conferidos; como o SIGA cobre todos os contratos do Estado, vem num arquivo que já é
baixado e não tem limite de pedidos (o PNCP responde 429 depois de uns 10 pedidos), não se constrói coletor de itens do PNCP. Ele fica
como conferência de um caso e como fonte para quando o SIGA faltar.

AD-MET-1 — o método de leitura (`docs/indicios/metodo.md`) mora numa classe nova, `app/Leitura.php`, que não recalcula sinais: lê os
fatores de `Empresas::riscos`, os alertas de contexto (série, fora do ramo, preço por unidade, capacidade) e as contradições novas,
e os traduz em achados (quatro partes, família, grau). As taxas de base são calculadas na mesma passada, sobre todos os fornecedores, e
ficam em cache. O histórico é uma tabela (`achado_historico`, migração nova) gravada por um executor de linha de comando no cron diário;
os relatórios são gerados do histórico, guardados como JSON em `app/dados/relatorios/` e mostrados no painel. O histórico inicial é
reconstruído uma vez, avaliando as regras a cada data de contrato (como o teste retroativo), marcado como reconstruído.
Implementação (15/12/2026): `Leitura::fontes` lê as listas em cache do `Empresas` e consultas em lote; `Leitura::montar` é pura; a base inteira fica em `Interno::emCache('leitura-<versão>')`, aquecida por `tools/aquecer_alertas.php leitura` (um processo por lista pesada, por causa dos 120 s de CPU) antes de `tools/leitura_casos.php --diario`. A reconstrução usa `desde` (data do fato); achado sem `desde` entra na primeira execução diária e usa a primeira vez do histórico.

AD-MET-2 — a IA do método roda no cron, nunca na consulta, pelo mesmo caminho da leitura do TCE (AD-TCE-8: SDK oficial, chave fora do
git, teto de chamadas). O que a IA produz fica numa tabela própria, com modelo, versão do prompt e resultado das travas; o painel
mostra só o que passou nas travas, marcado como gerado por IA. Modelo: decidido na validação do RF-MET-7, como foi no TCE.

AD-ORG-1 — a leitura por órgão é uma segunda passada da mesma classe (`Leitura`), sobre os contratos do SIGA agrupados pela sigla da
unidade, reaproveitando o universo de fornecedor privado, o caso_historico (fornecedores em padrão) e a categorização de objeto da
inexigibilidade (`Empresas::categoriaRamoObjeto`). Os cortes de 10% são recalculados a cada execução e gravados com a versão das
regras, para o relatório mostrar quando um corte mudou. Tabela própria de histórico (orgao_historico), migração nova. A página do
órgão já existe (`/painel/orgao`) e recebe a seção; não há página nova.
Implementação (16/12/2026): `Leitura::orgaoFonte` lê uma vez o `siga_contrato` (sigla = `SUBSTRING_INDEX(unidade, ' - ', 1)`; só fornecedor privado, por `Leitura::raizesPrivadas`, a mesma regra da empresa) e agrega por unidade, fornecedor, dia, modalidade e categoria; fica em `Interno::emCache('orgaos-linhas-<versão>')`. `Leitura::orgaoAvaliar` é pura e avalia uma data (janela de 24 meses, universo de R$ 10 milhões, sinais, cortes dos 10% por `corteTop`, achados). `orgaoBase` guarda a avaliação de hoje em cache e é recalculada por `orgaoDiario` depois dos padrões de empresa. `orgaoReconstruir` avalia cada fim de trimestre desde 03/2021 com os fornecedores que já eram padrão naquela data (`caso_historico.padrao_desde`). `orgao_historico` guarda grau, famílias, `padrao_desde`, `familias_desde` (JSON), `versao_regras` e `cortes` (JSON). `tools/leitura_casos.php` roda o órgão em processo próprio (`--orgao-diario`, `--orgao-reconstruir`), por causa dos 120 s de CPU; `tools/aquecer_alertas.php orgaos` aquece a fonte e a base. O vínculo das apurações do mês com a unidade é só o nome do órgão que publicou a matéria no Diário, casado pela sigla do SIGA (`Empresas::siglasSiga`); sindicâncias e decisões do TCE-RJ ficam de fora e o relatório mensal registra a limitação.

AD-EVT-1 — a leitura por evento é uma terceira passada, em classe própria (`Eventos`), com a mesma estrutura da leitura por órgão: fonte em cache
(`Interno::emCache`, uma leitura do `siga_contrato`), avaliação pura e testável, aquecimento no cron (`aquecer_alertas.php eventos`; os candidatos
semanais em `eventos-candidatos`, na segunda-feira), cabendo nos 120 s de CPU do servidor (são algumas centenas de contratos por evento).
- **Catálogo confirmado por pessoa, não agrupamento automático.** O agrupamento automático foi medido e mistura vocabulário de contrato com nome
  de evento; o custo de uma confirmação por evento é baixo, e um agrupamento errado gera achado falso. A máquina só propõe candidatos no relatório
  semanal; nada é gravado.
- **O catálogo vive no repositório, em `app/dados/eventos.json`** (como o `manual-painel.html` e os dados do archify), e não no banco nem em
  `docs/`: a mudança fica revisada, versionada e auditável, e o servidor lê o arquivo publicado com o código (`docs/` não é publicado). JSON, e
  não o YAML da especificação, porque o PHP do servidor não tem leitor de YAML e o formato é simples. A versão do cache inclui o catálogo e o vocabulário.
- **Sem tabela de histórico no P1** (RF-EVT-7, P2): vigente é padrão na edição mais recente, encerrado é padrão numa edição anterior que a mais
  recente não repete, ambos calculados a cada leitura.
- **Dossiês fora do git.** Os estudos de caso nominais não vão ao repositório público: são lidos de um diretório do servidor fora da árvore do
  código (`dossies_dir`; padrão `$HOME/doerj-var/dossies`), um arquivo `.md` por dossiê, slug = nome do arquivo validado (`^[a-z0-9-]+$`), nenhum
  caminho vem do usuário. O Markdown é convertido por `Dossies::markdown`, um conversor PHP mínimo (o do manual do painel é Python e roda na
  geração do HTML, não no servidor); HTML do texto é escapado e só entram links do painel e http(s). Sem editor no painel.
Implementação (17/12/2026): `Eventos::fonte` (apelido com fronteira de palavra no objeto normalizado, quantidade só quando o objeto a traz),
`Eventos::avaliar` (pura), `Eventos::base`/`caso`/`lista`/`doFornecedor`/`doOrgao`/`semanal`/`candidatos`; rotas `/painel/evento/<id>`,
`/painel/dossies` e `/painel/dossies/<slug>`.

## Atualização semanal dos benefícios — 16/12/2026

AD-BEN-8 (P1, implementado). A CODIN roda aos domingos às 6h10 no servidor. A SEFAZ roda às 6h40 no Agendador do Windows, envia o JSON por SSH e usa o mesmo bloqueio no servidor. A validação consolida repetições idênticas e rejeita conflitos de chave. O fluxo diário da coleta do Diário ficou independente.

A rotina semanal da linha do tempo só substitui o histórico após baixar todos os lotes e tabelas auxiliares da competência. A confirmação local da carga só é gravada depois do retorno bem-sucedido do servidor.

## Conferência da Receita e atualização semanal — 22/12/2026

O ponto de entrada semanal prepara somente o ambiente do leitor de configuração. O PHP CLI da hospedagem fica em /usr/local/bin. A rotina aceita um diretório alternativo de PHP para instalação e teste. A prova usa MySQL descartável e entrada padrão, sem acesso de escrita à produção.

A prova no MySQL real cobre repetição, pré-visualização sem escrita, rejeição de entrada vazia e reversão após erro SQL. A coleta local da SEFAZ usa o Chromium do Playwright e foi validada com um arquivo temporário.

## Vídeo institucional na home do LupaLegal — 24/12/2026

`app/Views/painel/entrada.php` usa o elemento `<video>` nativo (`controls playsinline preload="none"`), sem JavaScript próprio nem serviço externo. Os quatro arquivos ficam em `public/assets/lupa/video-*`, no mesmo domínio, e cabem na política de segurança de conteúdo que já existia. O nome dos arquivos de mídia leva a data: vídeo novo entra com nome novo.

## Prova independente da primitiva de snapshot SIGA (25/12/2026)

Prova sintética em sete tabelas InnoDB, uma conexão escritora, lock por esquema descartável, CAS de geração, validação final de todas as tabelas e integridade referencial antes do commit; leitores de múltiplas consultas devem fixar snapshot. A prova não constitui implementação do coletor real e não demonstra reversão pós-commit, crash do servidor ou capacidade da hospedagem.

## Prova de consumidor normativo em CI descartável (25/12/2026)

Isolado sob tests/norm_fixture: SQLite de teste e schema MySQL 8.4 exclusivamente sintético. Digest semântico da ficha, pin demonstrativo, high-watermark separado, CAS, leitor pinado, integridade referencial e auditoria pré-commit. Não há autenticação criptográfica real do produtor; o envelope de teste não implementa PKI.

## Hierarquia editorial (26/12/2026)

Token `--rotulo-campo` de CSS exclusivo do painel, #ffb477 no escuro e #9a4218 no claro. Aplica-se a listas de dados, rótulos de campos, cabeçalhos e pseudo-rótulos `data-label` da tabela-cartões; o seletor do painel prevalece sem editar o CSS/JS compartilhado. A escala visual separa cabeçalho, seção, subtítulo e dados, mantendo classes de severidade e valores. Impressão em cinza neutro. Sem IA, banco, rotas ou mudança no Markdown.

## Controles responsivos (26/12/2026)

O componente CSS `.abas` compartilhado por nove grupos no painel passa a botões discretos, com grade de duas colunas em 361--760 px e uma coluna em 360 px ou menos, estado `aria-current` e foco nativo. Desktop mantém flex-wrap. `.botao` e `.botao-copiar` adotam retângulo arredondado; links/indicadores de risco e controles de formulário mantêm a semântica. A view de licitações ALERJ encurta o rótulo visível Abertas e preserva o rótulo acessível completo, títulos e parâmetros. Sem novo JS.
