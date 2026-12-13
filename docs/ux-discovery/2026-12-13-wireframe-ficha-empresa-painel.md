# Wireframe da ficha de empresa do painel

**Data:** 13/12/2026  
**Escopo:** somente a ficha restrita em `/painel/empresa/...`  
**Status:** publicado no repositório público em 13/12/2026; produção pelo caminho privado do servidor  
**Responsável:** Manus AI

## Decisão recomendada

A ficha deve deixar de parecer uma coleção de cartões independentes e passar a funcionar como um roteiro de investigação. A ordem recomendada é: identidade, motivo da triagem, evidências, contexto, relações, contratações e próximos passos.

A mudança é editorial e estrutural. Ela não altera score, pesos, fatores, limiares, fontes, regras de casamento, dados exibidos ou permissões. A ficha pública em `/empresas/...` permanece fora do escopo.

A proposta reaproveita a narrativa investigativa já registrada no projeto: começar por uma pergunta delimitada, mostrar o fato que a originou, apresentar as explicações alternativas, indicar a lacuna documental e terminar com uma providência concreta. Consulte o estudo de UX de 12/12/2026 em [`docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md`](2026-12-12-painel-narrativa-investigativa.md).

## O problema que o wireframe resolve

Na implementação atual, a ficha começa corretamente com `Para a triagem`, mas logo depois distribui Receita, score, minutas e grafo numa grade de três colunas. O leitor precisa descobrir sozinho qual bloco responde a qual pergunta e por que o grafo aparece antes de sócios, contratos e sanções.

A ordem atual mistura três níveis de leitura:

- fatos de identificação da empresa;
- fatores que colocaram a empresa na fila;
- material de contexto que ajuda a conferir ou afastar uma hipótese.

Essa mistura aumenta o esforço de interpretação. O leitor vê muitos dados, mas não recebe uma sequência clara para decidir o que verificar primeiro.

## Princípios da reorganização

1. **A pergunta vem antes do inventário.** O motivo da triagem deve aparecer antes da lista completa de fatores.
2. **O score explica prioridade, não conclusão.** O número continua visível, mas acompanhado da frase de que ele organiza a fila de verificação.
3. **Cada bloco responde a uma pergunta.** O título da seção deve dizer o que o leitor consegue descobrir ali.
4. **Contexto não compete com evidência.** Grafo, capacidade econômica, TCE-RJ e linha do tempo entram depois dos fatores ativos.
5. **Fontes e limites acompanham os dados.** A origem e a data continuam próximas do conteúdo a que se referem.
6. **Nada importante depende de JavaScript.** A leitura completa deve continuar disponível em HTML, inclusive na impressão.
7. **A ficha conserva o aviso de indício.** Nenhuma mudança visual pode sugerir culpa, confirmação ou condenação.

## Wireframe de alto nível

```text
[Voltar para Empresas]

[01] Identidade da empresa
    Nome · CNPJ · origem · status “só no SIGA”, se aplicável · ficha pública
    Avisos cadastrais ou de situação da razão social

[02] Por que esta empresa está na fila?
    Pergunta principal da triagem
    Score e nível, com explicação curta
    Fatores ativos, agrupados por pergunta
    Três perguntas, agora em linguagem explicativa
    Nota de preço separada
    Ações: resumo de triagem · imprimir

[03] O que já foi encontrado nas fontes?
    Receita / cadastro
    Sanções
    Decisões do TCE-RJ
    Capacidade econômica
    Preço de medicamento, quando existir

[04] Que relações precisam de contexto?
    Grafo de relações
    Vínculos com outras contratadas
    Servidores com nome igual ao de sócio
    Sócio em comum com empresa sancionada

[05] Como a composição societária mudou?
    Sócios atuais
    Linha do tempo societária
    Doações eleitorais, quando existirem

[06] O que foi contratado?
    Contratos e atas do Diário
    Contratos do SIGA
    Licitações ou outros registros relacionados, quando o bloco existir

[07] O que conferir agora?
    Roteiro ou minutas de revisão
    O que esta ficha não mostra
    Aviso final de indício para verificação
```

### Regra de layout

No desktop, a ficha deve usar uma coluna narrativa principal. A grade atual de três colunas deve ser removida da abertura da ficha. Se algum bloco precisar de duas colunas internas, as colunas devem existir dentro da seção e obedecer à mesma linha superior, sem criar uma sequência visual independente.

No celular, tudo deve permanecer em uma única coluna, na mesma ordem do desktop. Não deve haver uma versão alternativa que reordene os blocos apenas por largura.

Cada etapa deve ter um marcador visual discreto, como `01`, `02` e `03`, ligado ao título por texto e não apenas por cor. O marcador não deve parecer uma nota de risco.

## Ordem exata dos blocos

### 01 — Identidade da empresa

**Objetivo:** responder “de quem estamos falando?” antes de apresentar qualquer sinal.

**Conteúdo, nesta ordem:**

1. link de retorno à fila de Empresas;
2. nome da empresa;
3. CNPJ ou raiz, com a origem do identificador;
4. nível e pontuação, se houver, apresentados como prioridade de triagem;
5. link para a ficha pública, quando existir;
6. selo e explicação `só no SIGA`, quando aplicável;
7. aviso sobre recuperação judicial, liquidação, massa falida ou falência na razão social, quando aplicável;
8. botão para o resumo de triagem;
9. botão para imprimir, seguindo a regra já existente de ficha completa.

**Texto de apoio recomendado:**

> Esta ficha reúne dados de fontes públicas para decidir o que conferir primeiro. O CNPJ, o nome e a origem do vínculo devem ser conferidos na fonte antes de qualquer conclusão.

Esse texto não cria uma nova regra. Ele apenas torna explícita a função da ficha e o caráter de verificação.

### 02 — Por que esta empresa está na fila?

**Objetivo:** responder “qual foi o motivo da triagem?” antes de mostrar o restante do histórico.

Esta deve ser a primeira grande seção da página e o principal ponto de atenção visual.

**Estrutura interna:**

```text
Por que esta empresa está na fila?

[pergunta editorial da triagem]
Com os dados disponíveis, o painel encontrou estes fatores para conferir.

[score e nível]
Pontuação: X · nível: médio/alto/baixo
O nível organiza a ordem de verificação; não é uma conclusão sobre a empresa.

[Fatores ativos]
Fator · peso · fonte · detalhe · como verificar · dúvida existente

[As três perguntas]
A. ...
B. ...
C. ...

[Preço]
Nota separada, fora da contagem das três perguntas.
```

A pergunta editorial deve ser montada apenas com os dados já disponíveis na ficha. Quando não houver um fator principal selecionado, usar um texto neutro:

> A empresa entrou na fila porque o cruzamento das bases encontrou os fatores listados abaixo. Leia cada fator com sua fonte e data.

Não inventar uma pergunta específica quando os dados não identificarem um fator dominante.

#### Substituição de “sem sinal nesta pergunta”

Usar:

> **Nenhum fator encontrado nesta pergunta.** O painel não encontrou, nas bases consultadas, um sinal pertencente a este grupo. Essa ausência não encerra a verificação.

Versão curta para telas muito compactas:

> Nenhum fator deste grupo apareceu nas bases consultadas.

A versão longa é preferível na ficha completa e no resumo copiável. Ela evita que “sem sinal” pareça uma afirmação de regularidade.

#### Organização dos fatores

Os fatores continuam sendo renderizados por `pn_fatores()` e continuam com o mesmo peso, fonte, detalhe e controles de revisão. A mudança proposta é posicioná-los dentro da seção narrativa e agrupar visualmente os fatores pelas perguntas A, B e C quando essa informação já existir no modelo.

A lista completa de fatores não deve ser escondida em um acordeão por padrão. O leitor precisa conseguir localizar o motivo sem abrir vários controles. Detalhes extensos podem continuar em `details` individuais.

#### Ações da etapa

Manter próximas do motivo da triagem:

- `Resumo de triagem (1 página)`;
- `Imprimir esta ficha` ou o botão equivalente já existente.

As minutas de revisão não devem ocupar uma coluna ao lado do score. Elas entram na etapa final, depois que o leitor viu o contexto e os contratos.

### 03 — O que já foi encontrado nas fontes?

**Objetivo:** apresentar os fatos de cadastro e os registros externos que sustentam ou contextualizam a triagem.

**Ordem interna:**

1. Receita;
2. Sanções;
3. Decisões do TCE-RJ;
4. Capacidade econômica;
5. Preço de medicamento, quando houver linhas para mostrar.

A Receita sobe para esta etapa porque responde à identidade e ao cadastro. Ela não deve aparecer visualmente ao lado do score como se fosse uma explicação equivalente a um fator.

As sanções vêm antes das relações porque são uma fonte direta de verificação documental. O texto deve preservar a distinção entre sanção vigente, sanção anterior e sanção de outro ente.

A capacidade econômica permanece como contexto. O título deve deixar claro que valores contratados e capital social não são, sozinhos, prova de irregularidade nem necessariamente fator de score.

O preço de medicamento continua fora do score. Quando existir, deve trazer a nota metodológica atual e ser apresentado como comparação de referência, não como conclusão sobre preço abusivo.

### 04 — Que relações precisam de contexto?

**Objetivo:** responder “há relações cadastrais ou institucionais que precisam ser examinadas junto com os contratos?”

**Ordem interna:**

1. grafo de relações;
2. vínculos com outras contratadas;
3. servidores com nome igual ao de sócio;
4. sócio em comum com empresa sancionada.

O grafo deve aparecer no início desta etapa, com uma frase que explique sua função:

> O grafo organiza relações encontradas nas bases. Ele ajuda a escolher o que comparar, mas não prova controle comum, combinação ou fraude.

O texto do grafo e a lista textual correspondente devem ser mantidos juntos. O botão `Ampliar o grafo` continua disponível, mas a informação essencial também precisa estar na lista.

A seção de vínculos deve destacar a pergunta documental: em qual processo, item, órgão e período as empresas participaram? O vínculo cadastral isolado não deve dominar a leitura.

Os blocos sobre nome igual e sócio em empresa sancionada devem continuar com seus avisos atuais, próximos do dado. Não usar vermelho ou selo de nível para relações que estão fora do score.

### 05 — Como a composição societária mudou?

**Objetivo:** responder “quem aparece na composição e que mudanças foram observadas ao longo do tempo?”

**Ordem interna:**

1. sócios atuais;
2. linha do tempo societária;
3. doações eleitorais, quando houver.

Os sócios vêm antes da linha do tempo porque são a referência que o leitor precisa para interpretar entradas e saídas. O aviso de CPF mascarado e uso restrito permanece imediatamente no começo da seção.

A linha do tempo deve manter o aviso:

> Coincidência de datas não é prova; confira o contexto.

A quantidade de edições comparadas deve ficar próxima do título ou da explicação metodológica. Uma edição única não deve ser apresentada visualmente como uma série histórica completa.

Doações eleitorais entram por último como cruzamento contextual, com o aviso de que homônimos são possíveis e que o cruzamento não prova favorecimento.

### 06 — O que foi contratado?

**Objetivo:** conectar os sinais aos instrumentos e aos processos que precisam ser conferidos.

**Ordem interna:**

1. contratos e atas do Diário;
2. contratos do Portal de Compras, o SIGA;
3. outros registros relacionados, se já forem exibidos pela ficha.

Os contratos devem ser apresentados depois dos fatores e relações. Assim, o leitor chega à lista sabendo qual pergunta deve levar para cada processo.

Para os contratos do Diário, manter em cada item:

- instrumento e órgão;
- situação e fim lido;
- valor publicado;
- objeto;
- processo;
- link para a publicação no Diário.

Para os contratos do SIGA, manter a explicação de que podem se sobrepor aos registros do Diário e que órgão e processo devem ser conferidos.

Quando houver um órgão citado na busca de origem, o selo `órgão citado` deve continuar destacando os itens correspondentes sem mudar a ordenação geral da narrativa.

### 07 — O que conferir agora?

**Objetivo:** fechar a ficha com uma providência prática e com os limites da informação disponível.

**Ordem interna:**

1. minutas ou roteiro para revisão;
2. `O que esta ficha não mostra`;
3. aviso final: `Indícios para verificação, não prova de irregularidade`.

As minutas devem ficar depois dos contratos porque só nesse ponto o leitor tem o contexto necessário para usá-las. O bloco pode conservar o conteúdo atual, mas deve ser introduzido por uma frase simples:

> Use este roteiro para transformar o sinal em uma solicitação de documentos. O roteiro não substitui a análise dos autos.

O bloco `O que esta ficha não mostra` deve permanecer no fim e continuar listando SEI, pagamentos, propostas perdedoras, contratos municipais ou federais, apurações em andamento e lacunas de cobertura.

A frase sobre ausência de indícios deve ser revisada para:

> Nenhum indício nesta ficha significa que nada apareceu nas bases públicas consultadas para este cadastro. A conferência ainda depende dos autos, das certidões oficiais e da edição oficial correspondente.

## Tratamento visual dos blocos

### Hierarquia

- O cabeçalho da empresa é a âncora de identidade.
- A seção `Por que esta empresa está na fila?` recebe o maior contraste estrutural, sem usar cor de risco como fundo dominante.
- As etapas 03 a 06 usam o mesmo padrão de painel, para não sugerir que todo contexto tem o mesmo peso do score.
- A etapa 07 usa um tratamento de encerramento, com o aviso e os limites em destaque moderado.

### Espaçamento

Cada etapa deve ter espaço vertical próprio e uma linha de separação clara. Os painéis internos devem ter menos margem do que as etapas externas. O leitor deve perceber agrupamento por proximidade, não por uma grade que coloca cartões de assuntos diferentes lado a lado.

### Cores

Preservar os tokens atuais do painel e as cores de nível já existentes. Não introduzir uma nova cor para cada etapa. O marcador numérico deve usar uma cor neutra ou o ciano institucional. Vermelho, amarelo e roxo continuam reservados aos níveis e significados existentes.

### Responsividade

Em telas grandes, o conteúdo pode ter uma coluna principal com largura confortável e uma coluna interna apenas para dados que realmente se comparam, como campos de Receita. O grafo pode ocupar a largura da etapa, mas sua lista textual precisa continuar acessível.

Em telas pequenas:

- os marcadores permanecem visíveis;
- títulos podem quebrar linha;
- os botões ocupam a largura disponível quando necessário;
- listas de contratos não viram uma sequência de cartões estreitos com texto comprimido;
- nenhum bloco é movido para antes do motivo da triagem.

### Impressão

A ordem impressa deve ser a mesma da tela. O resumo de uma página continua sendo uma saída diferente, mais curta, e não deve depender da ordem visual da ficha completa para fazer sentido.

## O que não muda

Não fazem parte deste wireframe:

- `Empresas::PESOS` ou qualquer peso;
- fatores, limiares e níveis;
- `Empresas::perguntasDe()`;
- regras de casamento por CNPJ, sócio, vínculo ou sanção;
- fontes de dados;
- autenticação por link;
- dados pessoais exibidos e suas proteções;
- ficha pública em `/empresas/...`;
- formato do banco;
- cálculo do grafo;
- textos jurídicos ou fundamentos dos fatores, salvo ajustes de clareza para a expressão “sem sinal”.

## Arquivos prováveis numa futura implementação

A implementação deverá ser pequena e incremental, concentrada em:

- `app/Views/painel/empresa.php`: reordenação dos blocos e textos de apoio;
- `public/assets/css/painel.css`: estilos das etapas narrativas, marcadores e layout de uma coluna;
- funções de peças em `app/Views/painel/_pecas.php`, somente se a mensagem das três perguntas for gerada ali;
- testes HTTP da ficha em `tests/provar_painel_http.php` e testes específicos existentes;
- `docs/manual-painel.md` e o HTML gerado, se a tela ou a redação oficial do painel for considerada alterada;
- `REQUIREMENTS.md`, `ARCHITECTURE.md` e `STEPS.md`, para registrar a fase e o estado real.

Nenhum desses arquivos deve ser alterado antes da aprovação deste wireframe e de um plano de implementação separado.

## Critérios de aceitação para a futura implementação

1. A ficha do painel mostra a identidade antes do motivo da triagem.
2. O score e os fatores aparecem antes do grafo, da capacidade econômica e das listas de contratos.
3. A seção `Por que esta empresa está na fila?` aparece antes das seções de contexto.
4. A frase `sem sinal nesta pergunta` deixa de aparecer na ficha e no resumo copiável.
5. A nova explicação informa que a ausência se refere às bases consultadas e ao grupo de fatores.
6. Todos os fatores atuais continuam presentes, com peso, fonte, detalhe e controles de revisão.
7. O grafo mantém uma alternativa textual equivalente.
8. A ficha pública `/empresas/...` não é alterada.
9. Score, pesos, fatores, limiares e regras de casamento permanecem byte a byte no comportamento.
10. A ordem funciona sem JavaScript e em tema claro, tema escuro, desktop, celular e impressão.
11. O manual do painel e seus testes permanecem coerentes com a tela.
12. A suíte existente e o pipeline de qualidade passam sem testes desabilitados.

## Decisão

Aprovado pelo usuário em 13/12/2026 junto do plano de implementação. A implementação local seguiu as sete etapas, a nova copy de ausência de fatores e a coluna narrativa; a publicação em produção continua condicionada ao quality gate verde e à confirmação final. O registro do que mudou está em `REQUIREMENTS.md` (RF-NAR-12 e 13), `ARCHITECTURE.md` (AD-NAR-7) e `STEPS.md`.

## Fontes internas consultadas

- [`app/Views/painel/empresa.php`](../../app/Views/painel/empresa.php) — ordem e conteúdo atuais da ficha restrita.
- [`public/assets/css/painel.css`](../../public/assets/css/painel.css) — tokens, grade, painéis, responsividade e impressão.
- [`app/Views/painel/_layout.php`](../../app/Views/painel/_layout.php) — cabeçalho, aviso permanente e carregamento de estilos.
- [`docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md`](2026-12-12-painel-narrativa-investigativa.md) — estudo de narrativa investigativa e recomendações de percurso.
- [`docs/manual-painel.md`](../manual-painel.md) — conceitos, telas, fatores e vocabulário oficial do painel.
- [`docs/falsos-positivos.md`](../falsos-positivos.md) — regra de que sinais apontam indícios para verificação, nunca culpa.
- [`AGENTS.md`](../../AGENTS.md) — escopo de atualização do manual e exigências de documentação e qualidade.

