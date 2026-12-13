# Ficha de empresa com storytelling Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reorganizar a ficha restrita de empresa do painel em uma sequência narrativa clara, corrigir a mensagem “sem sinal nesta pergunta” e publicar somente depois de testes verdes e confirmação final.

**Architecture:** A mudança será feita na view PHP existente da ficha e nos estilos compartilhados do painel. O servidor continuará renderizando HTML, os dados e as regras continuarão em `Empresas`, e nenhum cálculo novo será introduzido. A ordem visual será: identidade, motivo da fila, fontes, relações, composição societária, contratações e próximos passos.

**Tech Stack:** PHP 8+, HTML sem JavaScript novo, CSS existente em `public/assets/css/painel.css`, testes PHP/Python já presentes no repositório, GitHub Actions em `.github/workflows/quality.yml`.

## Global Constraints

- Alterar somente a ficha restrita em `/painel/empresa/...`; não alterar `/empresas/...`.
- Não alterar score, pesos, fatores, limiares, fontes, regras de casamento ou permissões.
- Os alertas apontam indícios para verificação, nunca culpa.
- A frase “sem sinal nesta pergunta” deve ser substituída por texto que mencione o grupo de fatores e as bases consultadas.
- A página deve continuar funcionando sem JavaScript novo, em tema claro, tema escuro, desktop, celular e impressão.
- Atualizar `REQUIREMENTS.md`, `ARCHITECTURE.md` e `STEPS.md` com o estado real.
- Se a tela ou o vocabulário oficial forem considerados alterados, atualizar `docs/manual-painel.md` e regenerar `app/dados/manual-painel.html` no mesmo commit.
- Não incluir credenciais, dados pessoais reais ou identificadores sensíveis em testes e documentação.
- Não publicar em produção sem confirmação final após a revisão dos testes e do diff.

---

### Task 1: Confirmar baseline e criar testes de regressão da ficha

**Files:**
- Modify: `tests/provar_painel_http.php`
- Inspect: `app/Views/painel/empresa.php`
- Inspect: `app/Views/painel/_pecas.php`

**Interfaces:**
- Consumes: rota HTTP de ficha já existente e fixtures atuais do teste.
- Produces: assertions que travam a nova ordem narrativa e o texto da ausência de fatores.

- [ ] **Step 1: Localizar os testes HTTP existentes da ficha**

Run:

```powershell
Select-String -Path tests\provar_painel_http.php -Pattern 'empresa|ficha|sem sinal|três perguntas|Para a triagem' -SimpleMatch
```

Expected: localizar os cenários que já carregam a ficha ou os helpers usados para criar uma sessão válida.

- [ ] **Step 2: Escrever primeiro o teste de ordem e copy**

Adicionar ao cenário HTTP da ficha assertions equivalentes a:

```php
$assert(strpos($html, 'Por que esta empresa está na fila') !== false, 'ficha: seção narrativa do motivo existe');
$assert(strpos($html, 'Nenhum fator encontrado nesta pergunta') !== false, 'ficha: ausência de fator usa explicação clara');
$assert(strpos($html, 'sem sinal nesta pergunta') === false, 'ficha: copy ambígua não aparece');
$assert(strpos($html, 'Por que esta empresa está na fila') < strpos($html, 'Grafo de relações'), 'ficha: motivo vem antes do grafo');
$assert(strpos($html, 'Grafo de relações') < strpos($html, 'Sócios'), 'ficha: relações vêm antes da composição societária');
$assert(strpos($html, 'Sócios') < strpos($html, 'Contratos e atas'), 'ficha: composição vem antes das contratações');
```

Usar somente os helpers e dados fictícios já existentes no arquivo. Não adicionar banco real, pessoa real ou CNPJ real.

- [ ] **Step 3: Rodar o teste e confirmar falha esperada**

Run:

```powershell
php tests/provar_painel_http.php
```

Expected: o novo teste falha porque a ordem atual e/ou a frase atual ainda não satisfazem o wireframe. Se o teste passar imediatamente, revisar a assertion antes de escrever código.

- [ ] **Step 4: Rodar o baseline da suíte rápida**

Run:

```powershell
python -m unittest discover -s tests -v
```

Expected: registrar o resultado e separar falhas preexistentes das falhas introduzidas pelo novo teste.

- [ ] **Step 5: Commitar somente a cobertura de regressão**

```powershell
git add tests/provar_painel_http.php
git commit -m "test: fixar ordem narrativa da ficha de empresa"
```

Não incluir alterações de view, CSS ou documentação neste commit.

### Task 2: Reorganizar a view da ficha restrita

**Files:**
- Modify: `app/Views/painel/empresa.php`
- Modify: `app/Views/painel/_pecas.php` only if the phrase is generated there

**Interfaces:**
- Consumes: `$triagem`, `$risco`, `$cad`, `$sancoes`, `$tcerj`, `$vinculos`, `$socios`, `$lt`, `$contratosDiario`, `$sigaContratos`, `$cap`, `$precoMed` e helpers existentes.
- Produces: HTML na ordem 01–07, mantendo IDs de âncora estáveis quando já usados por links internos.

- [ ] **Step 1: Separar mentalmente o markup em sete etapas sem alterar dados**

Na view, manter o cabeçalho atual e mover apenas a saída dos blocos para esta ordem:

1. Identidade da empresa: cabeçalho, CNPJ, origem, situação cadastral e ações de resumo/impressão.
2. Por que esta empresa está na fila: score, fatores, três perguntas e nota de preço.
3. O que já foi encontrado nas fontes: Receita, sanções, TCE-RJ, capacidade econômica e preço de medicamento.
4. Que relações precisam de contexto: grafo, vínculos, servidores com nome igual e sócio em empresa sancionada.
5. Como a composição societária mudou: sócios, linha do tempo e doações eleitorais.
6. O que foi contratado: Diário e SIGA.
7. O que conferir agora: minutas, limites e aviso final.

Não recalcular score, não mudar chamadas de `Empresas::*` e não renomear IDs de seção sem verificar referências.

- [ ] **Step 2: Corrigir a copy das três perguntas**

Substituir a saída literal `sem sinal nesta pergunta` por:

```text
Nenhum fator encontrado nesta pergunta. O painel não encontrou, nas bases consultadas, um sinal pertencente a este grupo. Essa ausência não encerra a verificação.
```

No resumo copiável, usar a mesma formulação em texto puro, sem HTML.

- [ ] **Step 3: Adicionar marcadores textuais das etapas**

Usar uma estrutura semântica equivalente a:

```html
<section class="ficha-etapa ficha-etapa--motivo" aria-labelledby="ficha-etapa-02">
  <div class="ficha-etapa__cabeca">
    <span class="ficha-etapa__numero" aria-hidden="true">02</span>
    <div>
      <p class="ficha-etapa__rotulo">Etapa 02</p>
      <h2 id="ficha-etapa-02">Por que esta empresa está na fila?</h2>
      <p class="apoio">O painel encontrou sinais para conferir. Esta seção explica a prioridade, não conclui o caso.</p>
    </div>
  </div>
  ...
</section>
```

O título deve continuar compreensível para leitor de tela mesmo se os estilos forem removidos. Não usar o número como único identificador sem o título.

- [ ] **Step 4: Rodar o teste de regressão**

Run:

```powershell
php tests/provar_painel_http.php
```

Expected: PASS para a ordem, os títulos e a ausência da frase antiga.

- [ ] **Step 5: Verificar que a ficha pública não mudou**

Run:

```powershell
git diff -- app/Views/empresa.php
```

Expected: nenhuma alteração no arquivo público.

- [ ] **Step 6: Commitar a reorganização HTML**

```powershell
git add app/Views/painel/empresa.php app/Views/painel/_pecas.php
git commit -m "feat: organizar ficha de empresa por etapas de investigação"
```

Adicionar `_pecas.php` somente se ele realmente tiver sido alterado.

### Task 3: Aplicar o layout narrativo no CSS do painel

**Files:**
- Modify: `public/assets/css/painel.css`
- Test: `tests/test_painel_css.py` if an existing CSS test covers the panel; otherwise extend the nearest existing panel test without adding a new dependency

**Interfaces:**
- Consumes: classes `ficha-etapa`, `ficha-etapa__cabeca`, `ficha-etapa__numero`, `ficha-etapa__rotulo` e agrupamentos já existentes.
- Produces: uma coluna narrativa no desktop e no celular, com estados de impressão, tema claro/escuro e movimento reduzido compatíveis.

- [ ] **Step 1: Escrever assertion CSS mínima antes da implementação**

Adicionar uma verificação que exija os seletores da nova estrutura e uma regra de impressão que preserve a ordem. A assertion deve ler o arquivo como texto e conferir apenas contratos estáveis, por exemplo:

```python
css = Path('public/assets/css/painel.css').read_text(encoding='utf-8')
assert '.ficha-etapa' in css
assert '.ficha-etapa__numero' in css
assert '@media print' in css
```

- [ ] **Step 2: Rodar a assertion e confirmar falha**

Run:

```powershell
python -m unittest tests.test_painel_css -v
```

Expected: FAIL pela ausência dos novos seletores. Se o projeto não tiver esse módulo, adicionar a assertion ao teste de CSS já usado pelo painel e executar o caminho real desse teste.

- [ ] **Step 3: Implementar estilos mínimos**

Adicionar regras no padrão dos tokens atuais:

```css
.ficha-etapa { margin: 1.5rem 0 0; padding: 1.25rem; border: 1px solid var(--vidro-borda); border-radius: .75rem; background: var(--vidro-brilho), var(--vidro-base); }
.ficha-etapa__cabeca { display: flex; gap: .8rem; align-items: flex-start; margin-bottom: 1rem; }
.ficha-etapa__numero { display: grid; place-items: center; flex: none; width: 2rem; height: 2rem; border: 1px solid var(--ciano); border-radius: .55rem; color: var(--ciano); font-weight: 800; }
.ficha-etapa__rotulo { margin: 0 0 .15rem; color: var(--ciano); font-size: .75rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
.ficha-etapa > .grade, .ficha-etapa > .ficha-grade { margin-top: .75rem; }
@media (min-width: 900px) { .ficha-etapa--motivo .ficha-grade { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 759px) { .ficha-etapa { padding: 1rem; } .ficha-etapa__cabeca { gap: .65rem; } }
@media print { .ficha-etapa { break-inside: avoid; color: #111; background: #fff; border-color: #999; box-shadow: none; } }
```

Ajustar os nomes dos agrupamentos para o markup final. Não usar `!important`, não introduzir dependência e não alterar tokens globais sem necessidade.

- [ ] **Step 4: Rodar o teste CSS e a ficha HTTP**

Run:

```powershell
python -m unittest tests.test_painel_css -v
php tests/provar_painel_http.php
```

Expected: PASS.

- [ ] **Step 5: Commitar o estilo**

```powershell
git add public/assets/css/painel.css tests/test_painel_css.py
git commit -m "style: dar ritmo narrativo à ficha de empresa"
```

### Task 4: Atualizar documentação do produto e do estado do projeto

**Files:**
- Modify: `REQUIREMENTS.md`
- Modify: `ARCHITECTURE.md`
- Modify: `STEPS.md`
- Modify: `docs/manual-painel.md` only if the wording/order of the official panel screen changes
- Regenerate: `app/dados/manual-painel.html` only if `docs/manual-painel.md` changes

**Interfaces:**
- Consumes: comportamento final da view e os testes verdes.
- Produces: documentação coerente com o estado implementado, sem declarar publicação antes dela ocorrer.

- [ ] **Step 1: Registrar o requisito da ordem narrativa**

Em `REQUIREMENTS.md`, registrar uma linha com status “implementado localmente” ou equivalente até a publicação. O aceite deve mencionar os sete blocos, a substituição da frase ambígua e a preservação do score.

- [ ] **Step 2: Registrar a decisão arquitetural**

Em `ARCHITECTURE.md`, registrar que a ficha continua server-rendered, que a narrativa é markup/CSS, que não há cálculo novo e que a ficha pública não participa da mudança.

- [ ] **Step 3: Atualizar o próximo passo real**

Em `STEPS.md`, registrar a fase de validação visual e o bloqueio de publicação até o quality gate e a confirmação final.

- [ ] **Step 4: Atualizar o manual somente se necessário**

Se o manual listar a ordem, título ou vocabulário da tela da ficha, atualizar o capítulo correspondente, a tabela de telas, o glossário quando couber e a versão do manual. Executar:

```powershell
python tools/manual_painel.py
python -m unittest tests.test_manual_painel -v
```

Se o manual já descrever conceitos sem fixar essa ordem, registrar a decisão em `REQUIREMENTS.md`/`ARCHITECTURE.md` e não alterar o manual por uma mudança puramente de apresentação.

- [ ] **Step 5: Commitar documentação**

```powershell
git add REQUIREMENTS.md ARCHITECTURE.md STEPS.md docs/manual-painel.md app/dados/manual-painel.html
git commit -m "docs: registrar narrativa da ficha de empresa"
```

Adicionar somente arquivos realmente modificados.

### Task 5: Verificação visual e quality gate local

**Files:**
- Inspect: `app/Views/painel/empresa.php`
- Inspect: `public/assets/css/painel.css`
- Create only if project convention requires: screenshot files under an ignored temporary directory

**Interfaces:**
- Consumes: commits das Tasks 1–4.
- Produces: evidência de que a ficha funciona em desktop, celular, tema claro, tema escuro e impressão.

- [ ] **Step 1: Rodar a suíte específica do painel**

```powershell
php tests/provar_painel_http.php
python -m unittest tests.test_manual_painel -v
```

Expected: PASS.

- [ ] **Step 2: Renderizar a ficha em desktop e celular**

Usar o mecanismo de renderização já adotado no projeto, sem navegador interativo. Conferir visualmente:

- o motivo da triagem está antes do grafo;
- a leitura forma uma coluna narrativa;
- nenhuma seção fica isolada ou deslocada;
- a mensagem de ausência de fator é legível;
- o conteúdo não extrapola a largura em 390px;
- o grafo mantém lista/legenda textual;
- os botões continuam acessíveis.

- [ ] **Step 3: Rodar o quality gate completo**

```powershell
python -m unittest discover -s tests -v
php tests/provar_prazos.php
python tools/doerj_download.py --autoteste
python tools/doerj_extrair.py --autoteste
python tools/doerj_temas.py --autoteste
python tools/doerj_carregar.py --autoteste
python tools/doerj_relacoes.py --autoteste
python tools/doerj_prazos.py --autoteste
python tools/lgpd.py
python tools/vocabulario.py
python tools/contraste.py
php app/provar_texto.php
```

Registrar o resultado completo e qualquer limitação externa.

- [ ] **Step 4: Revisar o diff e o status**

```powershell
git diff origin/main...HEAD --stat
git diff origin/main...HEAD -- app/Views/painel/empresa.php public/assets/css/painel.css tests/provar_painel_http.php
 git status --short
```

Expected: somente alterações relacionadas à ficha, seus testes e documentação; nenhum segredo, banco, dado pessoal ou alteração em `/empresas/...`.

- [ ] **Step 5: Preparar relatório de release**

Informar: commits, testes passados, cobertura disponível, telas verificadas, riscos, limitações e exatamente quais commits seriam enviados ao remoto.

### Task 6: Publicação em produção, somente após confirmação final

**Files:**
- No new source files.
- Remote action: `origin/main` or the project’s documented production branch, after verifying the actual deployment mechanism.

**Interfaces:**
- Consumes: quality gate verde, diff revisado e confirmação explícita do usuário.
- Produces: publicação rastreável e verificação pós-deploy.

- [ ] **Step 1: Mostrar o payload de publicação ao usuário**

Apresentar os commits exatos, branch/remoto, arquivos alterados, resultado do quality gate e o mecanismo de deploy identificado. Pedir confirmação explícita para enviar/publicar.

- [ ] **Step 2: Executar somente a ação confirmada**

Não usar credenciais no texto ou em arquivos. Não alterar servidor manualmente se o projeto não documentar esse caminho. Se o deploy for via push, enviar somente os commits revisados para o remoto autorizado.

- [ ] **Step 3: Verificar pós-publicação**

Abrir a rota pública autorizada de verificação ou executar o smoke test documentado. Confirmar:

- a ficha carrega sem erro PHP;
- a ordem narrativa está presente;
- `sem sinal nesta pergunta` não aparece;
- a ficha pública continua inalterada;
- o aviso de indício permanece visível.

- [ ] **Step 4: Registrar o estado final**

Atualizar `STEPS.md` para “publicado” somente com evidência da verificação pós-deploy. Se a publicação estiver bloqueada por infraestrutura ou autenticação, registrar como bloqueada, sem declarar sucesso.

## Self-review do plano

- O plano cobre o wireframe aprovado, incluindo a ordem 01–07 e a nova copy de ausência de fatores.
- Não há mudança planejada em score, pesos, fatores, limiares ou casamento de dados.
- A ficha pública está explicitamente protegida contra alteração.
- A implementação começa por teste que deve falhar antes do código.
- A publicação está separada da implementação e exige confirmação explícita.
- O estado atual já contém documentação e imagem não commitadas; elas não devem ser misturadas nos commits de código sem decisão específica.
