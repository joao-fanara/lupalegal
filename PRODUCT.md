# Product

<!-- impeccable:product-schema 1 -->

Este repositório tem dois produtos que dividem a mesma base de dados e o mesmo
código, mas não o mesmo público. Toda tarefa de interface diz para qual dos dois
está trabalhando.

## Platform

web

## Users

- **Painel lupalegal.rio (acesso restrito).** Servidores de ouvidorias,
  corregedorias, compras, licitações, gestão de contratos e controle interno ou
  externo. Cada um parte de uma pergunta profissional: pesquisar uma empresa,
  examinar uma contratação, acompanhar prazos ou compreender relações. O painel
  reúne os documentos, liga cada informação à fonte e apoia a verificação;
  a interpretação e a decisão continuam humanas. Entra por link pessoal.
- **Portal doerj.rio (público).** Qualquer pessoa que procura um ato do Diário
  Oficial do Estado do Rio de Janeiro, Poder Executivo: cidadão, jornalista,
  pesquisador, servidor. Lê, busca e baixa.

## Product Purpose

- Painel: reduzir o tempo entre uma demanda e a verificação documental. A
  promessa é “Do documento à verificação”: reunir a vida pública das
  contratações, mostrar relações e devolver cada afirmação à fonte. Sucesso é o
  servidor localizar as peças com menos esforço, chegar mais rápido à fonte
  primária, reconhecer o que falta e registrar uma decisão fundamentada —
  inclusive descartar com segurança o que não se sustenta.
- Portal: tornar o Diário Oficial legível e pesquisável, ato por ato, sem
  substituir a publicação oficial.

## Positioning

Documentos públicos reunidos para quem precisa entender, conferir e decidir.
O LupaLegal organiza a informação; o servidor constrói a verificação. O painel
cruza o Diário Oficial com bases públicas (Receita Federal, sanções da CGU,
TSE, PNCP, compras do Estado e outras fontes já documentadas), reconstituindo
a vida pública da contratação. Score, grafos, mapas e IA são recursos auxiliares
sob demanda, não o desfecho. A ferramenta oferece acervo, método e fontes; não
acusa, não classifica conduta e não emite parecer.

## Operating Context

- O servidor do painel trabalha com o documento oficial aberto ao lado e precisa
  ir da ficha à fonte em um clique.
- Fichas, roteiros e listas são impressos e copiados para processos de
  apuração.
- O mesmo servidor alterna entre fila, ficha da empresa, ficha do contrato, mapa
  e manual.

## Capabilities and Constraints

- Stack: PHP no servidor, HTML, CSS e JavaScript puros, sem framework nem etapa
  de build. Python para coleta e processamento. CSS em `public/assets/css`, JS em
  `public/assets/js`.
- Toda página entrega o conteúdo inteiro no HTML. JavaScript só melhora o que já
  existe (progressive enhancement).
- Score, pesos, fatores e limiares do painel são decisões de método documentadas
  em `docs/manual-painel.md`. Mudança de interface nunca altera pontuação.
- Toda tela, fator ou fonte nova no painel atualiza o manual no mesmo commit.

## Brand Commitments

- Nomes: **LupaLegal.rio** (painel) e **Portal de Normas do DOERJ** (doerj.rio).
- Site independente, não oficial: não é canal do Governo do Estado nem da
  Imprensa Oficial. Isso aparece onde a pessoa lê, não só no rodapé.
- O PDF servido pelo IOERJ não tem valor legal, e a consulta não substitui a
  publicação oficial.
- Voz: português claro, sem jargão desnecessário, sem adjetivo acusatório.
  "Indício para verificação", nunca "irregularidade" como conclusão.
- Design system: base Astryx em `public/assets/css/astryx-base.css`
  (espaçamento, raios, anel de foco). Cores, fontes, marca e temas são do
  projeto e não mudam sem decisão do mantenedor.

## Evidence on Hand

- Manual conceitual do painel: `docs/manual-painel.md` (servido em `/painel/manual`).
- Transição de produto, narrativa, navegação e interface: `docs/transicao-lupalegal.md`.
- Fluxos e regras: `docs/fluxos/`.
- Não há depoimentos, números de uso ou casos publicáveis. Não inventar.
- Casos com nome de empresa ou pessoa ficam fora do repositório e nunca entram
  em exemplos, telas de demonstração ou capturas.

## Product Principles

1. Tarefa antes de módulo: a abertura pergunta o que o servidor precisa fazer;
   a arquitetura técnica não dita a ordem da apresentação.
2. Fonte antes de conclusão: todo dado mostrado leva à fonte primária.
3. Indício não é prova: cada sinal diz o que ele não demonstra.
4. Contexto sob demanda: grafo, mapa, fluxos e IA aparecem quando ajudam a
   pergunta em curso, sem deixar de existir.
5. Ler sem JavaScript: o conteúdo inteiro chega no HTML.
6. Privacidade por padrão: CPF mascarado, dado pessoal só no painel restrito.
7. Método aberto: regras determinísticas, documentadas e testadas.
8. Respiro antes de densidade: mostrar menos por vez, bem separado, vale mais
   que caber tudo numa tela.

## Accessibility & Inclusion

- Obrigatório: a página inteira legível com JavaScript e CSS desligados, na
  ordem de leitura correta.
- HTML semântico (um `h1`, hierarquia de títulos, `nav`/`main`/`footer`, `alt`,
  `label`), contraste WCAG AA, foco visível e navegação por teclado.
- Impressão legível de fichas e roteiros.
- Legibilidade para quem tem dificuldade de leitura (dislexia, cansaço visual,
  leitura longa em tela): massa densa de texto sem separação clara entre
  elementos causa confusão e é tratada como defeito, não como gosto. Cada
  bloco precisa de limite visível (espaço, título ou filete), linhas curtas
  (até cerca de 75 caracteres), entrelinha generosa e um assunto por bloco.
