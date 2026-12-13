# Wireframe da ficha de contrato do painel

**Data:** 13/12/2026  
**Escopo:** somente a ficha restrita em `/painel/contrato?chave=...`  
**Status:** publicado em produção em 13/12/2026  
**Referências:** [ficha de empresa](2026-12-13-wireframe-ficha-empresa-painel.md) e [narrativa investigativa](2026-12-12-painel-narrativa-investigativa.md)

![Ficha do contrato em seis etapas, com a pergunta e as datas antes da pontuação](2026-12-13-wireframe-ficha-contrato-painel.png)

## Decisão recomendada

A ficha do contrato deixa de ser uma grade de três cartões e passa a ser um roteiro em seis etapas, na ordem do HTML:

1. identidade do contrato;
2. por que este contrato está na fila;
3. o que já foi encontrado nas fontes;
4. quanto custou e como se compara;
5. o que mudou ao longo do tempo;
6. o que conferir agora.

A mudança é editorial e de apresentação. Não altera score, pesos, fatores, limiares, fontes, regras de casamento, permissões, o resumo de uma página nem a página pública de contratos.

## O problema que o wireframe resolve

Na tela anterior, "O contrato", "Preço de medicamento" e "Fatores" ficavam lado a lado na mesma grade. O leitor via três assuntos independentes antes de saber qual pergunta deveria levar para os documentos. Em contratos com sanção na assinatura, a pergunta e as datas já vinham antes da pontuação, mas o restante da página não continuava essa história: o histórico de publicações ficava depois das minutas, e os limites da base não apareciam na ficha.

A ordem anterior misturava quatro níveis de leitura:

- identificação do instrumento e das partes;
- motivo da triagem e pontuação;
- dados de fonte e comparação de preço;
- o que aconteceu depois da assinatura e o que fazer com o sinal.

## Princípios

1. **A pergunta vem antes do inventário.** O motivo da triagem aparece antes da ficha técnica do contrato.
2. **As datas vêm antes da pontuação.** Em contrato com sanção na assinatura, a pergunta e as datas continuam acima de "de 100 pontos".
3. **Cada etapa responde a uma pergunta.** O título diz o que o leitor consegue descobrir ali.
4. **O custo é uma pergunta separada.** O valor do SIGA e a comparação de medicamento não competem com os fatores.
5. **O tempo vem antes da providência.** Aditivos, apostilas e rescisões aparecem antes das minutas.
6. **Nada importante depende de JavaScript.** A leitura completa continua em HTML, inclusive na impressão.
7. **O aviso de indício acompanha a conclusão.** Nenhuma etapa sugere culpa ou confirmação.

## Wireframe de alto nível

```text
[Voltar para Contratos]

[01] Identidade do contrato
    Número e tipo · empresa e CNPJ · órgão · objeto · processo (SEI)
    Texto de apoio: o que a ficha é e o que deve ser conferido na fonte

[02] Por que este contrato está na fila?
    Pergunta da triagem e datas, quando houver sanção na assinatura
    Score, nível e fatores
    As três perguntas
    Resumo de uma página e impressão

[03] O que já foi encontrado nas fontes?
    Publicação ou contratação, instrumentos, fim da vigência e situação
    Publicação no PNCP (art. 94), quando houver registro

[04] Quanto custou e como se compara?
    Valor no SIGA
    Preço de medicamento, quando houver comparação
    Sem comparação: dizer que a pergunta de preço segue em aberto

[05] O que mudou ao longo do tempo?
    Histórico de publicações, aditivos, apostilas e rescisões
    No contrato só do SIGA: explicar o que a ausência do Diário impede ver

[06] O que conferir agora?
    Minutas para revisão
    O que esta ficha não mostra
    Aviso final: indícios para verificação, não prova de irregularidade
```

### Regra de layout

O desktop usa uma coluna narrativa, com largura de leitura confortável. A grade de três colunas sai da ficha. Cada etapa é uma `<section class="ficha-etapa">` com marcador numérico, rótulo e título ligado por `aria-labelledby`. As peças internas continuam `.painel`, agora empilhadas.

No celular, a ordem é a mesma. Nenhum breakpoint pode reordenar as etapas. A impressão também mantém a sequência.

## Ordem exata dos blocos

### 01 — Identidade do contrato

**Objetivo:** responder "que instrumento é este e quem são as partes?" antes de qualquer sinal.

**Conteúdo, nesta ordem:**

1. link de retorno à fila de Contratos;
2. tipo e número do contrato;
3. empresa, com link para a ficha da empresa, e CNPJ;
4. órgão e selo `só no SIGA`, quando aplicável;
5. objeto;
6. processo, com a pesquisa no SEI existente;
7. aviso de gravação, quando houver.

**Texto de apoio:**

> Esta ficha reúne o que o painel sabe sobre este contrato e seus aditivos, para decidir o que conferir primeiro. O número, o processo e as datas devem ser conferidos na publicação oficial.

### 02 — Por que este contrato está na fila?

**Objetivo:** responder "qual sinal trouxe este contrato para a fila?" antes de mostrar o inventário de datas e valores.

**Estrutura interna:**

1. pergunta editorial da triagem, quando o contrato tem sanção na assinatura;
2. datas em ordem, com a data usada pelo painel e a leitura pela outra data;
3. "O que pode mudar a leitura" e "O que pedir primeiro";
4. ações "Conferir documentos" e "Registrar por que o sinal pode não se aplicar";
5. pontuação e nível, com a frase de que o nível organiza a prioridade;
6. fatores, com peso, fonte, detalhe, fundamento, "Como verificar" e dúvida;
7. as três perguntas.

O contrato sem sanção na assinatura não recebe uma pergunta inventada. A etapa abre com a pontuação e os fatores, e a leitura segue pelas três perguntas.

### 03 — O que já foi encontrado nas fontes?

**Objetivo:** apresentar os fatos de publicação e vigência que sustentam ou contextualizam a triagem.

**Ordem interna:**

1. "Datas e vigência": publicado ou contratado, instrumentos e fim da vigência com situação;
2. "Publicação no PNCP (art. 94)", quando houver registro: atraso, inconsistência ou data em dia.

O bloco não repete empresa, órgão, objeto e processo da etapa 01. Ele responde pelo que aconteceu depois da assinatura.

### 04 — Quanto custou e como se compara?

**Objetivo:** separar tamanho de preço.

**Ordem interna:**

1. valor no SIGA, quando informado;
2. preço de medicamento, quando houver linhas comparáveis;
3. quando não houver comparação, dizer que o score não compara preço e que a pergunta de preço segue em aberto.

O preço de medicamento continua fora do score. A nota metodológica existente acompanha a tabela.

### 05 — O que mudou ao longo do tempo?

**Objetivo:** mostrar aditivos, apostilas, prorrogações e rescisões na ordem das publicações.

**Conteúdo:**

- lista existente do histórico, com o link para cada publicação no Diário;
- no contrato só do SIGA, a explicação de que sem o Diário não se veem aditivos, vigência somada nem rescisão.

### 06 — O que conferir agora?

**Objetivo:** fechar a ficha com uma providência e com os limites da informação.

**Ordem interna:**

1. frase de uso do roteiro;
2. minutas para revisão;
3. "O que esta ficha não mostra";
4. orientação de triagem;
5. aviso final de indício.

As minutas saem do meio da página e passam a fechar a ficha, depois que o leitor viu o motivo, as fontes, o custo e o histórico.

## O que não muda

- `Empresas::PESOS_CONTRATO` e qualquer peso;
- fatores, limiares e níveis;
- `Empresas::perguntasDe()` e as três perguntas;
- regras de casamento por CNPJ, processo, sanção e valor;
- fontes de dados e cálculo do score;
- o resumo de uma página (`?resumo=1`) e suas regras;
- autenticação por link;
- dados pessoais e suas proteções;
- página pública de contratos e demais telas do painel.

## Arquivos alterados

- `app/Views/painel/contrato.php`: ordem das etapas e textos de apoio;
- `public/assets/css/painel.css`: medida de leitura do objeto e do bloco de pontos;
- `tests/provar_painel_http.php`: ordem das etapas e dos blocos;
- `docs/manual-painel.md` e `app/dados/manual-painel.html`: tela e capítulo 15.8;
- `REQUIREMENTS.md`, `ARCHITECTURE.md` e `STEPS.md`: registro da mudança.

## Critérios de aceitação

1. A ficha mostra as seis etapas na ordem do HTML.
2. A pergunta e as datas continuam antes de "de 100 pontos".
3. Os fatores aparecem antes da ficha técnica e do custo.
4. As minutas aparecem depois do histórico.
5. "O que esta ficha não mostra" aparece na ficha completa.
6. A página lê inteira sem JavaScript.
7. A ordem é a mesma no desktop, no celular e na impressão.
8. Score, pesos, fatores, limiares e regras de casamento ficam iguais.
9. O resumo de uma página e a página pública não mudam.
10. O manual e os testes acompanham a tela.

## Decisão

Implementado e publicado em produção em 13/12/2026, a pedido do usuário, seguindo o padrão da ficha de empresa. O envio foi pelo caminho privado do servidor, com backup e conferência de hashes.
