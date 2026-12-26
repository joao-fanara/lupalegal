# 01 · Acesso e roteamento do painel

Código: `public/painel/index.php` (porta única de `/painel/...`) e `app/PainelAcesso.php`.
Os códigos entre colchetes (`ACE-01`...) são as regras do [catálogo](regras.json), com arquivo e linha.

## 1.1 Pedido a pedido

```mermaid
flowchart TD
    REQ(["Pedido em /painel/..."]) --> ENT{"Caminho é /painel/entrar/TOKEN?"}

    ENT -- sim --> GET1{"Método GET?<br/>[ACE-02]"}
    GET1 -- não --> N403["403 página negado<br/>sem dizer o motivo"]
    GET1 -- sim --> TOK{"Token = 64 hex, sha256 no banco,<br/>não revogado e expira depois de agora?<br/>[ACE-01]"}
    TOK -- não --> N403
    TOK -- sim --> SES["Abre sessão nova, regenera o id,<br/>gera csrf de 32 bytes,<br/>grava log sem o token [ACE-02]"]
    SES --> R303["303 para /painel/<br/>(token some da barra)"]

    ENT -- não --> CK{"Cookie doerj_painel presente?<br/>[ACE-03]"}
    CK -- não --> N403
    CK -- sim --> VAL{"Acesso relido no banco:<br/>não revogado e não expirado?<br/>[ACE-04]"}
    VAL -- não --> ZERA["Zera a sessão"] --> N403
    VAL -- sim --> CSRF{"csrf da sessão tem 64 hex?<br/>[ACE-05]"}
    CSRF -- não --> N403
    CSRF -- sim --> MET{"Método"}

    MET -- POST --> POST["Ver 1.2"]
    MET -- "outro que não GET/HEAD" --> N405["405 [ACE-09]"]
    MET -- "GET/HEAD" --> TEMA{"/painel/tema?"}
    TEMA -- sim --> TV{"para = claro ou escuro?<br/>[ACE-10]"}
    TV -- não --> N400["400"]
    TV -- sim --> TC["Cookie painel_tema por 1 ano<br/>e 303 de volta (só para /painel)"]
    TEMA -- não --> BUSCA{"/painel/busca?"}
    BUSCA -- sim --> DEST["Escolhe o destino [ACE-11]<br/>e responde 303, sem log do termo"]
    BUSCA -- não --> AUD{"Arquivo da auditoria? desenho SVG,<br/>regras.json, cobertura.json, autenticacao.json<br/>ou página do archify,<br/>por nome de lista fechada [ACE-17]"}
    AUD -- sim --> ARQ["Serve o arquivo com a CSP do seu tipo,<br/>fora do log; nome fora da lista: 404"]
    AUD -- não --> LOG["Log da página: sem t, q, processo, aviso [ACE-12]<br/>IP truncado, 1 linha por minuto [ACE-13]"]
    LOG --> ROTA{"Rota conhecida?<br/>[ACE-15]"}
    ROTA -- sim --> VIEW["Monta a tela"]
    ROTA -- não --> N404["404"]
    VIEW -. exceção .-> N500["500 com mensagem genérica [ACE-16]"]
```

**Auditoria por geração (experimental, desativada por padrão) [ACE-18].** Depois de sessão e ACL válidas, as rotas `/painel/auditoria/atual` e `/painel/auditoria/g` + identificador estrito de geração aceitam somente GET/HEAD. Sem a opção explícita, retornam 404. Os URLs legados continuam no conjunto flat, sem redirecionar downloads. A entrada nova, quando habilitada, resolve o ponteiro e redireciona para a geração pinada; falhas de integridade não caem para flat. Arquivos versionados usam a lista fechada de tipos, hash, fstat e leitura no mesmo descritor; não são registrados como página. O menu permanece sem ativação automática. Nenhuma mudança na sessão, no score ou no banco.

## 1.2 O que o convidado pode gravar (POST)

O link dá acesso de leitura a tudo o que o painel mostra e permite três escritas: marcar um fator como em dúvida,
guardar o parecer de IA da dúvida e enviar um retorno estruturado de um caminho de verificação. O retorno de caminho
não tem texto livre, não altera o score e é lido na área interna. Marcar ou desfazer falso positivo e decidir dúvida
mudam o score de todos e ficam na área interna (`/interno`).

```mermaid
flowchart TD
    P(["POST em /painel/..."]) --> C1{"csrf do formulário = csrf da sessão?<br/>(comparação em tempo constante)"}
    C1 -- não --> X1["403 Pedido recusado."]
    C1 -- sim --> C2{"acao em {duvida, parecer_ia, caminho_feedback}?<br/>[ACE-06]"}
    C2 -- não --> X2["403 Este link não permite essa ação.<br/>(falso positivo e decisão: só em /interno)"]
    C2 -- sim --> AUT["Autor = NOME (INSTITUIÇÃO) via link<br/>nunca um campo do formulário [ACE-07]"]
    AUT --> AC{"acao"}
    AC -- duvida --> D["Empresas::marcarDuvida<br/>ver 05-revisao [REV-03]"]
    AC -- parecer_ia --> G["Empresas::guardarParecer<br/>ver 05-revisao [REV-04]"]
    AC -- caminho_feedback --> K["CaminhosBeneficios::registrarFeedback<br/>ver 19-beneficios [BEN-10]"]
    D --> OK{"Dados válidos?"}
    G --> OK
    K --> OK
    OK -- sim --> AV1["aviso = ok"]
    OK -- não --> AV2["aviso = invalido<br/>mensagem guardada na sessão"]
    AV1 --> VOLTA{"volta é caminho /painel/... válido?<br/>[ACE-08]"}
    AV2 --> VOLTA
    VOLTA -- sim --> R1["303 para a volta + aviso"]
    VOLTA -- não --> R2["303 para /painel/ + aviso"]
```

## 1.3 Busca única da Visão geral

```mermaid
flowchart TD
    T(["termo (até 120 caracteres)"]) --> V{"vazio?"}
    V -- sim --> E0["/painel/empresas"]
    V -- não --> D{"Dígitos = 14, ou 8 sem barra?<br/>[ACE-11]"}
    D -- sim --> Q["/painel/empresas?q=termo<br/>(busca por CNPJ ou raiz)"]
    D -- não --> P{"Tem barra, começa por SEI ou E-,<br/>ou tem 10 dígitos ou mais?"}
    P -- sim --> PR["/painel/empresas?processo=termo"]
    P -- não --> N["/painel/empresas?q=termo<br/>(busca por nome)"]
```

## 1.4 Rotas

| Rota | Tela (`app/Views/painel/`) | Regras principais |
|---|---|---|
| `/painel` | `geral.php` | [02](02-score-empresa.md), [04](04-score-contrato.md), [06](06-orgaos.md), [12](12-mapa.md) |
| `/painel/empresas` | `empresas.php` | fila do score por empresa, filtros de nível, órgão, fator e texto ([02](02-score-empresa.md)) |
| `/painel/empresa/` + 8 ou 14 dígitos | `empresa.php` | ficha: fatores, sanções, vínculos, linha do tempo ([03](03-fatores-empresa.md)) |
| `/painel/beneficios` | `beneficios.php` | base de benefícios fiscais (SEFAZ-RJ) e incentivos (CODIN/CPPDE) ([19](19-beneficios.md)) |
| `/painel/caminhos` | `caminhos.php` | biblioteca de caminhos de verificação ([19](19-beneficios.md)) |
| `/painel/contratos` | `contratos.php` | fila do score por contrato ([04](04-score-contrato.md)) |
| `/painel/contrato` | `contrato.php` | um contrato da fila, pela `chave` ([04](04-score-contrato.md), [09](09-pncp.md)) |
| `/painel/orgaos` | `orgaos.php` | exposição das pastas ([06](06-orgaos.md)) |
| `/painel/orgao/` + slug | `orgao.php` | uma pasta ([06](06-orgaos.md)) |
| `/painel/evento/` + id | `evento.php` | uma edição por vez de um evento do catálogo ([21](21-leitura-de-caso.md)) |
| `/painel/dossies` e `/painel/dossies/` + slug | `dossies.php` | dossiês de um diretório do servidor, fora do git ([21](21-leitura-de-caso.md)) |
| `/painel/prazos` | `prazos.php` | sala de situação dos prazos ([07](07-prazos.md)) |
| `/painel/sancionados` | `sancionados.php` | fornecedores com sanção federal vigente ([08](08-sancionados.md)) |
| `/painel/pncp` | `pncp.php` | prazo de publicação no PNCP ([09](09-pncp.md)) |
| `/painel/fluxos` | `fluxos.php` | carteiras por unidade, ano contra ano ([10](10-fluxos.md)) |
| `/painel/tomada-de-contas` | `tomada-de-contas.php` | matérias de tomada de contas ([11](11-tomada-de-contas.md)) |
| `/painel/inexigibilidade-em-serie` | `inexigibilidade-em-serie.php` | alertas de contratação: inexigibilidade em série e contrato fora do ramo ([20](20-inexigibilidade-serie.md)) |
| `/painel/relatorios` | `relatorios.php` | relatórios semanal e mensal da leitura de casos ([21](21-leitura-de-caso.md)) |
| `/painel/mapa` | `mapa.php` | cinco camadas por município ([12](12-mapa.md)) |
| `/painel/consulta-ia` | `consulta-ia.php` | pacote de consulta à IA ([05](05-revisao.md)) |
| `/painel/como-funciona` | `como-funciona.php` | pesos, grupos e níveis ([02](02-score-empresa.md)) |
| `/painel/manual` | `manual.php` | manual conceitual (`docs/manual-painel.md`) |
| `/painel/auditoria` | `auditoria.php` | estes fluxogramas, o catálogo de regras e a cobertura, gerados por `tools/auditoria_painel.py` |
| `/painel/auditoria/` + arquivo | (arquivo) | desenhos, `regras.json`, `cobertura.json`, `autenticacao.json` e as páginas do archify [ACE-17] |
| `/painel/tema` | (redireciona) | [ACE-10] |
| `/painel/busca` | (redireciona) | [ACE-11] |
| `/painel/entrar/TOKEN` | (redireciona) | [ACE-01], [ACE-02] |

Validades de link aceitas na criação (área interna): 24, 48, 72 ou 720 horas; outro valor vira 48 [ACE-14].
