# Registro de mudanças

O registro detalhado do desenvolvimento até 07/12/2026 ficou no repositório
privado de origem, que guarda também a operação do servidor. Daqui em diante,
cada mudança que vale para o projeto é registrada aqui, com a data e o que mudou
de verdade (não o que se pretendia fazer).

## 11/12/2026 — Decisões do TCE-RJ na ficha da empresa

Migração 055 (`tcerj_consulta`, `tcerj_voto`, com relator e colegiado extraídos da sessão), `tools/doerj_tcerj.py` (testado em `tests/test_doerj_tcerj.py`; rodado de verdade contra a API para a raiz 04216957, que gravou 3 votos), etapa no cron depois da CGU, seção `c-tce` na ficha e no resumo, linha "TCE-RJ" no bloco da triagem, manual 1.25. Nada disso pontua. Ainda não aplicado em produção; a varredura inicial começa quando a migração e o cron forem publicados. Registra como pendente a lente do controle externo (proposta em REQUIREMENTS.md).

## 11/12/2026 — Banco de teste por execução

As provas de `tests/` não usam mais nome fixo de banco: `tests/banco_teste.php` e `tests/banco_teste.py` criam `<base>_<8 hex>` por execução e apagam ao sair, então duas execuções simultâneas no mesmo MySQL não se derrubam. As cadeias (`provar_contratacoes.php` e `provar_credito.php` produzem; as provas HTTP, de exportação e `provar_credito_telas.sh` consomem) publicam o nome em `tmp/banco-<base>.txt`; o produtor apaga o banco da execução anterior da mesma cópia, e o consumidor aborta com aviso se o produtor não rodou. Ordem do `quality.yml` não mudou.

## 11/12/2026 — Links do painel para o portal público

No lupalegal.rio, que só serve o painel, os links relativos para páginas do portal (`/empresas/...` na "Ficha pública", `/ato/...`, `/prazos`) davam 404 do painel. A função `portal()` (`app/bootstrap.php`) os torna absolutos (`portal_url`, padrão `https://doerj.rio`) quando o pedido chega no host de `painel_url`; nos outros hosts continuam relativos. Prova em `tests/provar_painel_http.php`.

## 10/12/2026 — Narrativa dos gráficos (piloto)

Levantamento de ferramentas de storytelling avaliado e registrado em `ARCHITECTURE.md`: nenhuma entra como dependência de runtime. Piloto em CSS puro nas barras de `/painel/prazos` (`painel.css`, travado por `tests/test_narrativa_css.py`). Próximo, se o piloto agradar: aplicar o mesmo padrão aos halteres de `/painel/fluxos` e ao mapa de calor.

## 07/12/2026 — Código aberto

Primeira versão pública: o código do LupaLegal.rio e do Portal de Normas do
DOERJ, sem o histórico do repositório privado, sem dados de infraestrutura e
sem contatos pessoais. Licença AGPL-3.0.
