# Menu do Painel de Indícios RJ: revisão de arquitetura de informação (03/12/2026)

Pedido do usuário: o menu horizontal da área restrita (`https://doerj.fanara.com.br/painel/`) está "sem ordem
lógica"; pediu para estudar agrupamento, reordenação e uma solução de design/UX. Este documento é o estudo e a
proposta. **Implementado em 03/12/2026** no código local (ver seção 11); a publicação em produção fica pendente.

Protótipo navegável: [prototipo-menu-painel.html](prototipo-menu-painel.html) — abra no navegador e use a barra
inferior para alternar **Atual**, **A · grupos** e **B · barra**, e o tema claro/escuro. Os retratos abaixo saem
dele.

## 1. O que foi medido

- **Tela real**: a captura do usuário, em 1920 px e tema claro; o layout atual também foi reproduzido no protótipo em 1536 px para comparar.
- **Código**: `app/Views/painel/_layout.php` (linhas 40–53) e `public/assets/css/painel.css` (linhas 128–136).
- **Manual**: a tabela 2.1 de `docs/manual-painel.md` já descreve a pergunta que cada tela responde; foi ela que
  serviu de base para agrupar.
- **Descoberta de UX de 27/11/2026**: o item 8 já registrava "menu em pílula vira elipse no celular quando quebra
  em linhas". O problema de hoje é o mesmo, um passo antes: a quebra não tem regra nem no desktop.
- **Contagem**: 11 destinos + a marca dentro do mesmo trilho. No código, duas rotas de ficha (`/painel/empresa/...` e
  `/painel/contrato`) não acendem o item pai, porque o teste de ativo compara prefixos no plural.

### O menu de hoje

![Menu atual, réplica em 1536 px](menu-atual-replica-1536.png)

## 2. Diagnóstico

| # | Problema | Evidência | Consequência |
|---|---|---|---|
| 1 | **Sem hierarquia** | Os 11 destinos têm o mesmo peso visual e a mesma pílula | O olho não sabe onde começa a triagem e onde começa o material de apoio |
| 2 | **Ordem mistura naturezas** | Entidades (Empresas, Contratos, Órgãos), visões (Mapa), assuntos/fontes (PNCP, Tomada de contas), listas derivadas (Sancionados) e ajuda (Como funciona, Manual) lado a lado | "Prazos críticos" fica entre Contratos e Órgãos; "Sancionados" e "Tomada de contas" ficam depois da ajuda |
| 3 | **A marca é um item** | "PAINEL DE INDÍCIOS RJ" ocupa ~190 px dentro da pílula | Compete com os destinos e come o espaço que falta para agrupar |
| 4 | **Rótulos irregulares** | "Sancionados" (adjetivo), "PNCP" (sigla), "Mapa" (mapa de quê?) | Baixo "scent": quem não conhece o painel não sabe o que esperar |
| 5 | **Ajuda no meio da tarefa** | "Como funciona" antes de "Sancionados" e "Tomada de contas" | Ajuda vira destino principal e empurra assunto de fiscalização para o fim |
| 6 | **Sem "onde estou" na ficha** | `/painel/empresa/...` não acende "Empresas"; `/painel/contrato` não acende "Contratos" | A pessoa perde a âncora justamente quando está no detalhe |
| 7 | **Quebra sem regra** | `flex-wrap` no trilho inteiro; em largura média os itens caem em linhas arbitrárias; no celular vira elipse | A ordem visual deixa de corresponder à ordem lógica |
| 8 | **11 itens contra a heurística** | Referências de governo recomendam ~7 no primeiro nível de uma barra horizontal | Sem grupos e rótulos, a barra fica densa; com grupos, o custo cai |

## 3. Princípio

1. **Agrupar pela pergunta que a página responde**, não pelo tipo de dado. A tabela 2.1 do manual já tem essa
   pergunta escrita; o menu deve refleti-la.
2. **Ordenar pelo fluxo da triagem**: a fila → os cruzamentos que qualificam o caso → os recortes que dão contexto
   → a ajuda. Quem chega com uma denúncia entra pela esquerda e avança para a direita.
3. **Ajuda é utilitário**, não destino de trabalho: fica no fim, separada, sem competir com Empresas e Contratos.
4. **A marca sai do trilho**: vira link para a Visão geral, no início da linha, como um wordmark.
5. **O menu é um mapa, não uma lista**: os rótulos dos grupos são o que ensina a estrutura a quem chega.

## 4. Proposta recomendada (A)

### 4.1 A nova ordem

| Grupo | Destinos, nesta ordem | Pergunta que o grupo responde | Por que aqui |
|---|---|---|---|
| **Triagem** | Visão geral · Empresas · Contratos | "Por onde começo, quem e o quê?" | É a fila pontuada; começa pelo panorama e desce para a entidade e o instrumento |
| **Cruzamentos** | Sanções · Prazos críticos · Tomada de contas · PNCP | "O que qualifica ou desmente este caso?" | Todos leem o acervo **fora do score**: sanção × contrato, contrato × vigência, Diário × processo, contrato × prazo de publicação |
| **Recortes** | Órgãos · Mapa | "Como isso se distribui?" | As duas lentes de contexto: por pasta e por município |
| **Ajuda** | Como funciona · Manual | "Como ler o que estou vendo?" | Resumo e documento completo, no fim e separados |

A ordem dentro de **Cruzamentos** vai da empresa para o contrato e daí para o órgão: **Sanções** (quem foi punido)
→ **Prazos** (o que vence) → **Tomada de contas** (quem respondeu) → **PNCP** (o órgão publicou). É a mesma
hierarquia de Triagem (Empresas → Contratos) prolongada para os cruzamentos.

### 4.2 O que muda de lugar, e por quê

| Destino | Hoje | Proposta | Motivo |
|---|---|---|---|
| Prazos críticos | 4º, entre Contratos e Órgãos | 2º de Cruzamentos | Deixa de parecer um tipo de contrato; é leitura operacional fora do score |
| Sancionados | 9º, depois de Como funciona | 1º de Cruzamentos | É o cruzamento mais forte e estava escondido no fim; o rótulo vira **Sanções** |
| Tomada de contas | 10º, quase no fim | 3º de Cruzamentos | É consulta ao Diário, não apêndice; fica junto dos outros cruzamentos |
| PNCP | 6º, no meio | 4º de Cruzamentos | É indicador de publicação do órgão, não um portal de consulta; fecha o grupo |
| Órgãos | 5º | 1º de Recortes | Junta-se ao Mapa, a outra lente de distribuição |
| Como funciona / Manual | 8º e 11º | Ajuda, à direita | São apoio, não tarefa; param de interromper a sequência |

### 4.3 Rótulos

- **"Sancionados" → "Sanções"**: fica um substantivo, paralelo a Prazos, Contratos e Órgãos; a página continua
  "Fornecedores sancionados" no título. É a única mudança de texto proposta; se o usuário preferir manter
  "Sancionados", o agrupamento funciona igual.
- **"PNCP" fica**: é sigla conhecida do público de compras, e a página se explica no título ("Publicação no PNCP,
  art. 94"). "Publicação no PNCP" daria mais scent, mas custa ~100 px e aperta a barra em 1366 px.
- **"Prazos críticos", "Tomada de contas", "Como funciona" e "Manual" ficam**: são nomes já usados no manual e nos
  testes; trocar só para encurtar criaria duas verdades.
- **"Visão geral" fica**: é o nome da tela e o destino inicial; a marca também leva para lá, mas o item explícito
  continua necessário para quem aprendeu a navegar por ele.

## 5. Desenho

### 5.1 Barra larga (≥ 1440 px)

![Proposta A, 1536 px](menu-a-1536.png)

- **Marca fora do trilho**, à esquerda, como link para `/painel/`; 15 px, caixa alta, ciano.
- **Quatro colunas**: rótulo do grupo em 13 px, caixa alta, `letter-spacing` .13em, cor de apoio; abaixo, os links
  em 15 px. Um filete vertical separa os grupos.
- **Ajuda à direita**, separada pelo espaço: tarefas à esquerda, apoio à direita.
- **Item ativo**: pílula suave ciano com borda, como hoje; sem mudar a linguagem de vidro do painel.
- **Altura do cabeçalho não muda** em 1536 px: 140 px, o mesmo do menu atual, porque o rótulo ocupa o espaço que a
  pílula usava como respiro vertical.

![Proposta A, 1440 px](menu-a-1440.png)

Em 1440 px a barra ainda cabe com os rótulos (16 px de folga nas laterais). É o limite seguro.

![Proposta A, 1920 px](menu-a-1920.png)

### 5.2 Barra compacta (1360–1439 px)

![Proposta A compacta, 1366 px](menu-a-1366.png)

![Proposta A no limite, 1360 px](menu-a-1360.png)

- Os rótulos dos grupos **saem da tela**, mas continuam no HTML para leitores de tela (ficam recortados, não com
  `display:none`). Os filetes continuam marcando os grupos; o padding dos links diminui.
- Em 1366 px a barra termina a ~19 px da borda. Em 1360 px, a ~17 px. É o piso: abaixo disso, menu.

### 5.3 Menu (abaixo de 1360 px)

À esquerda, a marca; à direita, o botão **Menu**. Aberto, um painel opaco cobre o conteúdo, com os quatro grupos,
rótulos e linhas de 52 px (alvo de toque confortável). O item ativo continua marcado.

![Menu no celular, 390 px](menu-a-mobile-390.png)

Fechado, o cabeçalho fica com uma linha só:

![Menu fechado, 390 px](menu-a-mobile-fechado-390.png)

Em 1100 px (tablet ou janela estreita) o mesmo menu, sem quebrar a barra:

![Menu em 1100 px](menu-a-1100.png)

- Implementação sem JavaScript novo: `<details>/<summary>` nativo; o painel é posicionado abaixo do cabeçalho e
  rola dentro dele se a tela for baixa.
- O botão pode mostrar a seção atual ("Menu · Visão geral"), mas o título da página já diz onde a pessoa está; por
  isso o protótipo usa só "Menu".

### 5.4 Tema escuro

![Proposta A no tema escuro, 1536 px](menu-a-escuro-1536.png)

Os mesmos tokens do painel (`--apoio`, `--tinta`, `--ativo-*`), sem cor nova. O ciano continua só em link, moldura
e item ativo.

### 5.5 Estados e detalhes

| Estado | Regra |
|---|---|
| Ativo | `aria-current="page"`; pílula ciano suave, texto em negrito |
| Ativo em ficha | `/painel/empresa/*` acende **Empresas**; `/painel/contrato*` acende **Contratos**; `/painel/orgao*` acende **Órgãos** |
| Hover | véu claro, sem deslocamento |
| Foco | contorno de 3 px já existente, sem remover |
| Impressão | nav e menu ocultos (`@media print`; incluir `.cab__mobile` na lista) |
| Toque | 52 px de altura no menu; 34 px na barra (ponteiro) |

## 6. Acessibilidade

- `<nav aria-label="Painel">` com quatro grupos; cada grupo é um `<ul aria-labelledby="...">` apontando para o
  rótulo visível. Na barra compacta, o rótulo fica recortado, mas permanece no nome acessível.
- A marca é um link para a Visão geral; não recebe `aria-current` (o item "Visão geral" recebe).
- O menu do celular é um `details` nativo: teclado, leitor de tela e foco funcionam sem script. Ao fechar, os links
  saem da ordem de tabulação.
- Contraste: rótulos em `--apoio` (7:1 no claro, 8:1 no escuro); links em `--tinta`; ativo em `--ativo-*`. Nada
  abaixo de 13 px, e 13 px só nos rótulos de grupo, em caixa alta e negrito.
- A ordem do DOM é a ordem visual; não há `tabindex` positivo.

## 7. Alternativas consideradas

| Opção | O que é | A favor | Contra | Veredito |
|---|---|---|---|---|
| **B — barra contínua** | Mesma ordem, sem rótulos; grupos só por filetes; ativo por sublinhado | Mais baixa e discreta; cabe em 1366 sem modo compacto | Não ensina os grupos; "Sanções" logo após "Contratos" parece continuação da mesma lista | Boa se a altura do cabeçalho for crítica; não é o caso |
| **C — dois níveis** | Quatro seções (Triagem, Cruzamentos, Recortes, Ajuda) com submenu | Escala para 20+ telas; primeiro nível com 4 itens | Todo dia custa dois cliques para Empresas, Contratos e Prazos; menu suspenso é frágil no toque | Guardar para quando passar de ~13 destinos |
| **D — barra lateral** | Navegação vertical fixa, grupos abertos | Melhor leitura de rótulos longos; escala; cabe tudo | Muda o esqueleto da página e come largura de tabela, que é o que o painel mais precisa | Não agora; considerar na separação do painel em domínio próprio |

A recomendação é **A**. Ela preserva o modelo plano (um clique para qualquer destino), que é o que o uso diário
pede, e resolve a ordem com grupos explícitos.

![Alternativa B, 1536 px](menu-b-1536.png)

## 8. O que a implementação tocou

| Arquivo | Mudança |
|---|---|
| `app/Views/painel/_layout.php` | Marca fora do `<nav>`; array de grupos e laço que renderiza `<div class="cab__grupo">` + `<ul>`; mapa de ativo para as rotas singulares; `<details>` do menu no celular |
| `public/assets/css/painel.css` | Substituir o bloco `.cab__nav` (linhas 131–136) pelas regras de grupo, barra compacta, menu e breakpoints; manter `@media print` escondendo a navegação e incluir `.cab__mobile` na lista de ocultos |
| `docs/manual-painel.md` | Nenhuma tela, fator ou peso muda, então a tabela 2.1 continua correta (ela usa o título "Fornecedores sancionados", não o rótulo do menu). Conferir se o manual cita o nome do menu em outro ponto; só subir a versão e rodar `python tools/manual_painel.py` se o texto conceitual mudar |
| `tests/provar_painel_http.php` | As provas de PNCP e Tomada continuam valendo (o `<a>` e o `aria-current` não mudam); acrescentar: os quatro rótulos de grupo, o menu do celular e o ativo em `/painel/empresa/...` |
| `tests/test_manual_painel.py` | Nenhuma mudança de código; o teste falha se o manual não citar a tela ou se o HTML estiver velho |
| `STEPS.md` | DP-24 com a decisão pendente |

- **Sem dependência nova, sem JavaScript obrigatório.** O menu usa `details`; a barra é CSS.
- **Orçamento**: P (meio dia) para layout e CSS, mais o manual e as provas no mesmo commit. O risco maior é o
  limiar de 1360 px: a barra compacta tem ~17 px de folga; se a fonte não carregar, ela pode quebrar. A prova
  visual em 1360, 1366 e 1440 entra no mesmo commit.
- **Manual e teste no mesmo commit** é regra do projeto; não é opcional.

## 9. Como medir depois

1. **Visual**: 360, 390, 768, 1024, 1280, 1360, 1366, 1440, 1536 e 1920 px; em cada um, `scrollWidth == innerWidth`
   (sem rolagem horizontal) e o menu utilizável por teclado.
2. **Ativo**: abrir uma ficha de empresa, um contrato e um órgão; o item pai tem de estar aceso.
3. **Tarefas** (com 3 a 5 pessoas do piloto, se houver): "ache a empresa X", "veja os prazos que vencem em 30 dias",
   "veja as sanções", "abra o manual". Medir acertos, tempo e cliques; comparar com a linha de base de hoje.
4. **Log**: o painel já registra as páginas vistas; comparar a distribuição de entradas antes/depois, sem criar
   rastreamento novo. Amostra pequena: serve para sinal, não para significância.

## 10. Decisões (03/12/2026)

- **Ordem e grupos**: aprovados como no protótipo (Triagem / Cruzamentos / Recortes / Ajuda).
- **"Sancionados" → "Sanções"**: aprovado; a página continua "Fornecedores sancionados" no título.
- **Ajuda à direita**: aprovada.
- **Implementação**: feita no código local em 03/12/2026; **publicação pendente**.
- **Consulta à IA**: continua fora do menu; confirmar na próxima revisão.

## 11. Implementação (03/12/2026)

- `app/Views/painel/_layout.php`: marca como link fora do `<nav>`; array de quatro grupos; `details` do menu;
  ativo por prefixo (`/painel/empresa` acende Empresas, `/painel/contrato` acende Contratos, `/painel/orgao`
  acende Órgãos).
- `public/assets/css/painel.css`: bloco do menu (grupos, rótulos, compacto de 1360–1439 px, menu abaixo de
  1360 px, painel opaco, `z-index` do cabeçalho) e `.cab__menu` no `@media print`.
- `docs/manual-painel.md` v1.8: parágrafo "Menu" na seção 2.1; `app/dados/manual-painel.html` regerado.
- `tests/provar_menu_painel.php`: 14 conferências, sem banco.
- `.github/workflows/quality.yml`: passo "Menu do painel (render sem banco)".
- `STEPS.md`: DP-24 resolvida; publicação pendente.

**Provas executadas:** `php tests/provar_menu_painel.php` (15 ok), `python -m unittest tests.test_manual_painel -v`
(5 ok) e `php -l app/Views/painel/_layout.php`. O layout real foi renderizado com o CSS de produção e conferido em
1536 px e 390 px, com o menu aberto. `tests/provar_painel_http.php` **não rodou** nesta sessão porque não há MySQL
local; é o passo de CI que cobre a rota com sessão.

**Publicação:** publicada em 03/12/2026 por SSH direto, com backup do código anterior; ver `STEPS.md`.

## 13. Ajuste do cabeçalho (03/12/2026, 11h)

Depois de ver o menu no ar, o usuário pediu mais respiro entre a marca e o menu e melhor distribuição das duas
linhas do topo (acesso/validade e aviso). O cabeçalho passou a ter três faixas:

1. **Topo:** marca à esquerda (18 px, caixa alta) e acesso/validade/tema à direita (15 px). A marca deixou de
   dividir a linha com a navegação.
2. **Aviso:** o texto de LGPD em linha própria, 15 px, entre a marca e a navegação.
3. **Navegação:** depois de um filete, com padding próprio; o primeiro grupo alinha com a marca.

Depois de ver essa versão, o usuário pediu a navegação **30 px mais baixa**. O espaço entrou entre o aviso e o
filete (`.cab__linha { margin-top: 1.875rem }`), sem mexer na marca nem no acesso. O cabeçalho fica com ~173 px,
perto dos 171 px da versão anterior, mas com a marca separada do menu.

No celular, a ordem vira marca + Menu na primeira linha, acesso na segunda e aviso na terceira. O painel do menu
abre logo abaixo do acesso, sobre o aviso.

![Cabeçalho, 1915 px](cabecalho-1915.png)

![Cabeçalho, 1440 px](cabecalho-1440.png)

![Cabeçalho compacto, 1366 px](cabecalho-1366.png)

![Cabeçalho no celular](cabecalho-mobile-390.png)

![Cabeçalho no celular, menu fechado](cabecalho-mobile-fechado-390.png)

O protótipo e as capturas da seção 5 mostram a primeira versão do cabeçalho (marca dentro da faixa do menu); a
versão final é esta, publicada em 03/12/2026.

## 12. Fontes consultadas

- **Manual do Painel de Indícios RJ**, tabela 2.1 e capítulos 20, 23, 24 e 25 — a pergunta de cada tela.
- **Descoberta de UX de 27/11/2026** ([2026-11-27-painel-triagem-discovery.md](2026-11-27-painel-triagem-discovery.md)),
  item 8 (menu em pílula no celular) e a jornada do triador.
- **Georgia — Information Architecture** ([digital.georgia.gov](https://digital.georgia.gov/book/export/html/49)):
  limite de ~7 termos no primeiro nível de uma navegação horizontal.
- **USWDS — header com megamenu** ([designsystem.digital.gov](https://designsystem.digital.gov/components/headers/basic-mega/)):
  megamenu quando um menu passa de seis links; a barra principal deve caber com poucas seções.
- **Bootstrap 6 — nav overflow / Priority+** ([getbootstrap.com](https://getbootstrap.com/docs/6.0/components/nav-overflow)):
  o padrão de esconder o excedente em "More" quando o espaço acaba; foi considerado e preterido porque esconderia
  destinos de fiscalização.
- **Digital Agency (Japão) — horizontal menu** ([design.digital.go.jp](https://design.digital.go.jp/dads/components/horizontal-menu/)):
  muitos itens na horizontal dificultam achar o destino; organizar e considerar hierarquia.

A pesquisa foi de orientação, não de código: não há implementação aberta copiada. O desenho segue os tokens e a
linguagem que o painel já usa.



## 14. Ajuste de largura (15/12/2026)

Com Benefícios fiscais e Auditoria, o menu passou a 14 destinos e o limiar de 1480 px ficou baixo: em 1536 px a barra media 1577 px contra 1472 px úteis, com rolagem horizontal e os itens das pontas cortados. A barra agora usa espaçamento compacto e quebra por grupo inteiro (`flex-wrap: wrap`) se um destino novo não couber; o botão "Menu" continua abaixo de 1480 px. Medido no Chromium: 1413 px de conteúdo mínimo, sem rolagem horizontal de 360 a 1920 px, uma linha a partir de 1480 px e rótulos dos grupos visíveis a partir de 1600 px. O contrato de CSS está em `tests/provar_menu_painel.php`; o manual 1.48 registra a regra. A publicação está pendente.
