---
name: LupaLegal.rio e Portal de Normas do DOERJ
description: Mesa de verificação documental e leitura do Diário Oficial do RJ
colors:
  portal-noite: "#192844"
  portal-noite-fim: "#472774"
  portal-acento: "#00508c"
  portal-acento-claro: "#e3edf7"
  portal-realce: "#05f2f2"
  portal-fundo: "#eef3f9"
  portal-superficie: "#ffffff"
  portal-superficie-2: "#f6f8fc"
  portal-borda: "#e1e6ef"
  portal-borda-2: "#d2dae7"
  portal-tinta: "#192844"
  portal-tinta-suave: "#4b5563"
  portal-ressalva-fundo: "#fbf5e7"
  portal-ressalva-tinta: "#5b451a"
  portal-perigo: "#9c2c1e"
  painel-fundo: "#0b1721"
  painel-superficie: "#142632"
  painel-linha: "#37515d"
  painel-ciano: "#56ceb7"
  painel-link: "#84e6cf"
  painel-tinta: "#ecf4f6"
  painel-apoio: "#abc0c8"
  painel-foco: "#ffe08a"
  painel-alto: "#ff8a7a"
  painel-medio: "#ffc857"
  painel-baixo: "#b9a8ff"
  painel-lima: "#c6f432"
  painel-botao: "#1c4145"
  painel-botao-hover: "#275259"
  painel-claro-fundo: "#edf3f3"
  painel-claro-tinta: "#152e38"
  painel-claro-ciano: "#1b8b80"
  painel-claro-foco: "#1d4ed8"
typography:
  capa:
    fontFamily: "Nunito Sans, system-ui, Segoe UI, Roboto, Arial, sans-serif"
    fontSize: "clamp(2.25rem, 5.2vw, 4.25rem)"
    fontWeight: 400
    lineHeight: 1.03
    letterSpacing: "-0.035em"
  pagina:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "clamp(1.75rem, 3vw, 2.25rem)"
    fontWeight: 600
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  secao:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 700
    lineHeight: 1.2
  destaque:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.3
  corpo:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.6
  apoio:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.5
  detalhe:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.4
  numero:
    fontFamily: "Nunito Sans, system-ui, sans-serif"
    fontSize: "2rem"
    fontWeight: 700
    lineHeight: 1.1
    fontFeature: "tnum"
rounded:
  inner: "4px"
  element: "8px"
  raio: "10px"
  container: "12px"
  cartao: "20px"
  page: "28px"
  full: "9999px"
spacing:
  "1": "0.25rem"
  "2": "0.5rem"
  "3": "0.75rem"
  "4": "1rem"
  "5": "1.25rem"
  "6": "1.5rem"
  "8": "2rem"
  "12": "3rem"
components:
  portal-botao:
    backgroundColor: "{colors.portal-acento}"
    textColor: "{colors.portal-superficie}"
    rounded: "{rounded.raio}"
    padding: "0.6rem 1.1rem"
  portal-botao-hover:
    backgroundColor: "#24365c"
  portal-botao-leve:
    backgroundColor: "{colors.portal-superficie}"
    textColor: "{colors.portal-acento}"
    rounded: "{rounded.raio}"
    padding: "0.45rem 1rem"
    height: "2.5rem"
  portal-campo:
    backgroundColor: "{colors.portal-superficie}"
    textColor: "{colors.portal-tinta}"
    rounded: "{rounded.raio}"
    padding: "0.55rem 0.75rem"
    height: "2.75rem"
  portal-selo:
    backgroundColor: "{colors.portal-superficie-2}"
    textColor: "{colors.portal-tinta-suave}"
    rounded: "{rounded.full}"
    padding: "0.12rem 0.55rem"
  portal-cartao:
    backgroundColor: "{colors.portal-superficie}"
    rounded: "{rounded.raio}"
    padding: "0.8rem"
  painel-botao:
    backgroundColor: "{colors.painel-botao}"
    textColor: "{colors.painel-tinta}"
    rounded: "{rounded.full}"
    padding: "0.55rem 1.1rem"
  painel-botao-hover:
    backgroundColor: "{colors.painel-botao-hover}"
  painel-cartao:
    backgroundColor: "{colors.painel-superficie}"
    textColor: "{colors.painel-tinta}"
    rounded: "{rounded.container}"
    padding: "1.1rem"
---

# Design System: LupaLegal.rio e Portal de Normas do DOERJ

<!-- Registro do que já está no CSS em 18/12/2026 (public/assets/css). Os valores normativos são os do CSS; este arquivo os descreve. -->

## Overview

**Creative North Star: "Mesa de verificação documental"**

Dois produtos, uma mesa de trabalho. O Portal de Normas (doerj.rio) é a porta da frente: claro, institucional, com as cores lidas do tema do portal rj.gov.br, feito para ler e buscar atos do Diário Oficial. O painel LupaLegal.rio é a mesa documental atrás dela: vidro escuro, busca, tarefas, fichas e relações, onde o servidor reúne as peças de uma demanda, abre as fontes e constrói a própria verificação. A metáfora não é uma sala de suspeitos nem uma fila de acusações. Os dois dividem a mesma fonte (Nunito Sans, servida do próprio site), a mesma base Astryx de espaçamento, raios e foco, e a mesma regra de leitura sem JavaScript.

A densidade é de ferramenta, não de vitrine. Cada tela serve a uma tarefa de conferência: o dado, a fonte, a data, o fundamento e o que aquilo não prova. A abertura tem uma ação principal e no máximo quatro percursos; recursos analíticos continuam disponíveis sem competir com a pesquisa. Cor serve para estado e severidade, nunca para decoração ou conclusão.

**Key Characteristics:**
- Dois mundos irmãos: portal claro (`base.css`) e painel escuro com tema claro opcional (`painel.css`, `html[data-tema="claro"]`).
- Uma fonte só, Nunito Sans de 400 a 800, com números tabulares nas contagens.
- Tokens Astryx (`--spacing-*`, `--radius-*`, anel de foco) por baixo; cores e marca próprias por cima.
- Contraste de cada par medido por `tools/contraste.py`.
- Tudo legível sem JavaScript e sem CSS; impressão com regras próprias.

## Colors

O portal é azul-marinho institucional sobre fundo frio; o painel é petróleo escuro com ciano e uma escala quente de severidade.

### Primary
- **Azul Institucional** (#00508c): botão principal, links de ação e selo de destaque no portal.
- **Ciano de Triagem** (#56ceb7): marca e realce do painel escuro; no tema claro vira o verde-petróleo (#1b8b80).

### Secondary
- **Marinho do Estado** (#192844): cabeçalho do portal e tinta principal do texto claro.
- **Roxo de Fim de Degradê** (#472774): fim do degradê do cabeçalho e cor do foco no portal.

### Tertiary
- **Lima de Fator** (#c6f432): nome do fator no painel escuro; no tema claro, verde-oliva (#4F7A00).
- **Escala de Severidade**: alto (#ff8a7a), médio (#ffc857), baixo (#b9a8ff) no escuro; (#b42318), (#855400), (#5b3fd0) no claro.

### Neutral
- **Fundo Frio** (#eef3f9) e **Superfície** (#ffffff, #f6f8fc): página e cartões do portal.
- **Bordas** (#e1e6ef, #d2dae7, forte #6b7a99): divisões e contorno de campo no portal.
- **Petróleo Noturno** (#0b1721) e **Painel** (#142632): fundo e vidro do painel escuro.
- **Tinta** (#ecf4f6) e **Apoio** (#abc0c8): texto principal e secundário no escuro.
- **Ressalva** (fundo #fbf5e7, tinta #5b451a): aviso de dado frágil ou alterado.

### Named Rules
**The Severity-Only Warm Color Rule.** Vermelho, âmbar e lilás só marcam severidade de indício. A orientação (etapa da ficha, tipo de dado, mudança de assunto) usa uma família fria e dessaturada de azuis e verdes. Tela de uma cor só é defeito: dá sensação de clausura e não diz onde se está.
**The Government Palette Rule.** As cores do portal vêm do tema público do rj.gov.br e não mudam sem nova leitura da fonte.
**The Measured Pair Rule.** Par de cor novo só entra depois de medido por `tools/contraste.py` (WCAG AA).

## Typography

**Display Font:** Nunito Sans (com system-ui, Segoe UI, Roboto, Arial)
**Body Font:** Nunito Sans
**Label/Mono Font:** ui-monospace, Cascadia Mono, Consolas, para número de processo e código

**Character:** uma sans-serif humanista e arredondada que deixa o texto oficial menos áspero sem perder seriedade.

### Hierarchy
- **Capa** (400, clamp(2.25rem, 5.2vw, 4.25rem), 1.03, -.035em): só o `h1` da página inicial; grande e leve.
- **Página** (600, clamp(1.75rem, 3vw, 2.25rem), 1.2, -.025em): `h1` das demais páginas.
- **Seção** (700, 1.375rem, 1.2): `h2`. No painel, título de painel em 1.2rem com -.018em.
- **Destaque** (700, 1.125rem): título de cartão e abertura.
- **Corpo** (400, 1rem, 1.6): texto corrido e campos, até 78ch nos detalhes de fator.
- **Apoio** (600, 0.875rem): rótulos, notas, tabelas e menu.
- **Detalhe** (600, 0.75rem): selos, legendas e eixos de gráfico.
- **Número** (700, 2rem, 1.1, tabular): indicadores; 1.5rem em lista compacta.

### Named Rules
**The One Family Rule.** Uma família só. Hierarquia vem de peso e tamanho, não de outra fonte.
**The Tabular Count Rule.** Contagem, peso e valor usam `font-variant-numeric: tabular-nums`.

## Layout

Coluna de leitura com menu lateral no portal; no painel, cabeçalho em três faixas (marca e acesso, aviso permanente, navegação) e grade de painéis de 1, 2 e 3 colunas em 760px e 1200px. Abaixo de 1480px a navegação do painel vira um botão "Menu" feito com `details`/`summary`, sem JavaScript. A Visão geral abre pela busca e por quatro tarefas; o percurso é uma região contígua, sem cartão dentro de cartão, e não há bloco final repetindo destinos. Na prévia pública, os quatro grupos dos 21 destinos usam `details`/`summary`, com o primeiro aberto. Grades usam `minmax(min(100%, 15rem), 1fr)` para nunca estourar no telefone. Respiro padrão de 1.25rem; espaçamento novo usa `--spacing-*`. Títulos de ferramenta têm escala estável, sem a grande variação tipográfica de uma página promocional.

### Named Rules
**The Breathing Room Rule.** Nenhuma massa de conteúdo sem limite visível. Blocos diferentes ficam separados por pelo menos `--spacing-6` (1.5rem) ou por título e filete; itens de uma mesma lista, por pelo menos `--spacing-3` (.75rem). Texto corrido não passa de 75ch, com entrelinha de 1.55 ou mais.
**The Measure Rule.** Toda linha de texto, inclusive item de lista, linha de metadados e sequência de fatores, fica entre 45 e 75 caracteres (de 8 a 12 palavras). Lista não é exceção: sequência de itens emendados por " · " vira lista com um item por linha. O olho que volta ao início da linha seguinte não pode se perder.
**The One Subject Rule.** Um assunto por bloco. Se um painel precisa de dois títulos internos, ele vira dois painéis ou ganha `details`/`summary`.
**The Task Before Module Rule.** A primeira hierarquia é a pergunta e a tarefa do servidor, não o inventário técnico. Uma abertura de ferramenta tem uma ação principal e até quatro atalhos explicados.
**The Progressive Disclosure Rule.** Complexidade secundária pode ser recolhida com `details`/`summary`, desde que o conteúdo permaneça no HTML, o teclado opere e o estado atual continue identificável. Nada depende de JavaScript para aparecer.
**The Flat Region Rule.** Um cartão não contém outro cartão para simular hierarquia. Regiões internas usam proximidade, espaço e filete; cartão só marca um limite semântico real.
**The Self-Explaining Label Rule.** Toda etiqueta de desenho (grafo, mapa, radar, halteres) diz o que é e quem é sem depender de hover nem de legenda. Número leva a unidade ("12 empresas", "2 contratos"). Código solto ("BEN-DOA-01", "p.p." sem explicação) não vai a público: mostre o nome legível, com o código entre parênteses se for preciso. Palavra vaga ("antiga") cede ao termo exato ("não vigente"). O tipo de relação mora no nó, não numa aresta que o desenho pode ocultar por falta de espaço. A legenda vem antes do desenho e só confirma o que o desenho já diz.

## Elevation & Depth

O portal é plano com uma sombra ambiente leve nos cartões. O painel usa vidro: fundo translúcido com `backdrop-filter: blur(12px)`, borda com topo mais claro e manchas de luz difusa no fundo. Sem suporte a `backdrop-filter`, ou na impressão, o vidro vira cor opaca.

### Shadow Vocabulary
- **Sombra do portal** (`box-shadow: 0 1px 2px rgba(25,40,68,.05), 0 8px 24px rgba(25,40,68,.06)`): cartões e blocos.
- **Sombra do vidro** (`box-shadow: 0 5px 16px rgb(1 10 15 / .13)`): painéis do painel escuro.
- **Sombra do campo** (`box-shadow: inset 0 2px 4px rgb(0 0 0 / .25)`): campos no painel.

### Named Rules
**The Opaque Fallback Rule.** Todo vidro tem uma cor opaca de reserva (`--vidro-opaco`) para impressão e navegador sem filtro.

## Shapes

Cantos suaves e consistentes: 10px em botão e campo do portal, 12px em painel, 20px em cartão grande, pílula em selo e em botão do painel. Bordas de 1px em tudo que se clica ou se agrupa.

## Components

### Buttons
- **Shape:** cantos suaves no portal (10px); pílula no painel (9999px).
- **Primary:** no portal, azul institucional com texto branco, padding .6rem 1.1rem, peso 600; no painel, petróleo (#1c4145) com borda clara e peso 700.
- **Hover / Focus:** escurece para #24365c (portal) ou clareia para #275259 (painel) em 150ms; afunda 1px ao clicar; foco com contorno de 2 a 3px na cor de foco do tema.
- **Leve:** fundo de superfície, borda #d2dae7, texto azul, altura mínima de 2.5rem.

### Chips
- **Style:** selo em pílula, 0.75rem, peso 600, borda e fundo neutros.
- **State:** variantes por sentido (alterado, revogado, fraco, relação); selo com link ganha borda e texto na cor de acento no hover.

### Cards / Containers
- **Corner Style:** 10px no cartão de ato, 12px no painel.
- **Background:** branco no portal; vidro petróleo no painel.
- **Shadow Strategy:** ver Elevation & Depth.
- **Border:** 1px na cor de borda do tema.
- **Internal Padding:** .8rem no portal, 1.1rem no painel.

### Inputs / Fields
- **Style:** altura mínima de 2.75rem, borda de 1px, cantos de 10px (portal) ou .5rem (painel), rótulo em `label` visível acima.
- **Focus:** contorno de 3px na cor de foco, afastado 2px.

### Navigation
- **Style:** menu lateral em grupos com rótulo no portal; no painel, barra agrupada que vira "Menu" em `details`/`summary` abaixo de 1480px. Link "Pular para o conteúdo" escondido até receber foco.

### Fator de indício
Bloco de assinatura do painel: nome do fator em lima, peso em pílula tabular, fonte em texto de apoio e detalhe até 78ch, com a dúvida que o fator levanta logo abaixo.

### Mesa documental — MVP B reconstruído

A Leitura do caso usa duas colunas: fatos, frequência e próximo passo; documentos e fontes na lateral. Em mobile e impressão a leitura segue essa ordem. Rótulos e ícones frios não representam gravidade. O disclosure Entenda este sinal preserva aviso e método originais, sem hover obrigatório. A frequência mantém contagem, denominador e limite. O próximo passo reaproveita documento, local e explicação possível. Sem grafo novo, novo workflow ou motion decorativo nesta fase.

## Do's and Don'ts

### Do:
- **Do** usar `--spacing-*` e `--radius-*` da base Astryx em CSS novo.
- **Do** medir todo par de cor novo com `tools/contraste.py`.
- **Do** fazer menus, filtros e listas expansíveis com `details`/`summary`, que funcionam sem JavaScript.
- **Do** dar a todo vidro uma cor opaca para impressão.
- **Do** respeitar `prefers-reduced-motion` em toda animação.
- **Do** separar blocos com espaço, título ou filete, e limitar texto corrido a 75ch.

### Don't:
- **Don't** trocar a fonte, as cores do portal ou a marca sem decisão do mantenedor.
- **Don't** usar vermelho, âmbar ou lilás fora da escala de severidade.
- **Don't** deixar uma tela inteira num só matiz; cada etapa ou tipo de dado ganha sua cor fria de orientação.
- **Don't** esconder conteúdo atrás de JavaScript ou de opacidade zero sem classe ligada pelo próprio script.
- **Don't** criar modo escuro no portal: o portal do governo é claro.
- **Don't** empilhar tabelas, listas e parágrafos sem respiro entre eles; densidade sem separação é defeito de legibilidade.
- **Don't** pôr nome de pessoa, CPF ou caso real em exemplo, captura ou componente de demonstração.

## Hierarquia editorial de informação (26/12/2026)

O laranja queimado (#9a4218 claro, #ffb477 escuro) identifica rótulos de campos, não risco. Título de página tem peso 800, seção 750, subtítulo 650, rótulos 700 e menores que valores de 400/500. Cabeçalhos ficam legíveis; linhas de dados, links e indicadores não ganham laranja. Cartões móveis preservam o título da entidade e dão respiro aos pares label/valor, sem cor na impressão. A hierarquia dos grupos de orientação e a escala de severidade permanecem independentes.

## Controles responsivos de filtro e ação (26/12/2026)

Os controles do painel usam retângulos de canto arredondado (.65rem), separados por espaço, com borda visível e no mínimo 44px de altura. Abas de filtro são opções individuais; selecionada tem preenchimento, peso 750 e filete interno inferior, sem usar cor como único recurso. Em mobile, duas colunas e uma abaixo de 361px; textos longos não truncam. Menu, rótulos, links comuns, chips de gravidade e callouts preservam seus papéis.
