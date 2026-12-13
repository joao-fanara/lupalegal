# Ficha de contrato com storytelling — plano de implementação

**Objetivo:** reorganizar a ficha restrita de contrato em seis etapas narrativas, sem mudar cálculo, dados, permissões ou o resumo de uma página.

**Arquitetura:** a ordem é marcação no servidor. `app/Views/painel/contrato.php` usa as mesmas peças (`pn_pergunta_triagem`, `pn_fatores`, `pn_tres_perguntas`, `pn_preco_medicamento_tabela`, `pn_minutas`, `pn_texto_nao_mostra`) dentro de `<section class="ficha-etapa">`. `painel.css` só espaça e mantém a sequência no celular e na impressão. Nenhuma chamada nova a `Empresas::*` e nenhum JavaScript novo.

## Fases

### Fase 1 — Fixar a ordem em teste

- [x] Acrescentar ao `tests/provar_painel_http.php` a ordem `ficha-etapa-01` a `06`.
- [x] Fixar `k-fat` antes de `k-dados` antes de `k-his`, e as minutas depois do histórico.
- [x] Fixar a ausência da grade de três colunas na ficha do contrato.
- [x] Rodar a prova depois da view nova e confirmar 282 ok, sem falhas.

### Fase 2 — Reorganizar a view

- [x] Etapa 01: identidade, partes, objeto e processo.
- [x] Etapa 02: pergunta e datas, quando houver; score, fatores e três perguntas.
- [x] Etapa 03: publicação, instrumentos, vigência e PNCP.
- [x] Etapa 04: valor e preço de medicamento, com a nota de que o preço segue em aberto.
- [x] Etapa 05: histórico de publicações.
- [x] Etapa 06: minutas, limites e aviso final.

### Fase 3 — Apresentação

- [x] Reutilizar `.ficha-narrativa` e `.ficha-etapa` da ficha de empresa.
- [x] Dar medida de leitura ao objeto e ao bloco de pontos.
- [x] Conferir desktop, celular, tema claro, tema escuro e impressão.
- [x] Confirmar que nenhum breakpoint usa `order` ou `grid-template-areas` para reordenar.

### Fase 4 — Documentação e manual

- [x] Criar o wireframe em `docs/ux-discovery/2026-12-13-wireframe-ficha-contrato-painel.md`.
- [x] Registrar RF-NAR-15 e RF-NAR-16 em `REQUIREMENTS.md`.
- [x] Registrar AD-NAR-9 em `ARCHITECTURE.md`.
- [x] Registrar a fase em `STEPS.md`.
- [x] Atualizar a tabela de telas e o capítulo 15.8 do manual; subir a versão e regerar o HTML.

### Fase 5 — Prova final

- [x] `php tests/provar_painel_http.php` sem falhas.
- [x] `python -m pytest tests/test_manual_painel.py tests/test_narrativa_css.py tests/test_fluxos.py`.
- [x] `python tools/manual_painel.py --verificar`.
- [x] Conferir a página no navegador com o fixture local.
- [x] Publicar em produção pelo repositório privado e conferir a ficha real (seis etapas, pergunta antes da nota, sem grade, sem aviso de PHP).

## Riscos e cuidados

- **Não mover a pergunta para depois do score.** O RF-NAR-1 continua valendo.
- **Não esconder conteúdo.** As etapas são empilhadas; nada vira acordeão por padrão.
- **Não duplicar o resumo.** O link de uma página aparece uma vez em cada caminho (com e sem sanção).
- **Não quebrar âncoras.** `k-dados`, `k-preco-med`, `k-fat` e `k-his` continuam existindo.
- **Não alterar o resumo.** `_contrato_resumo.php` fica fora do escopo.
