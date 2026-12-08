# Acordos (`/acordos`)

Página pública com convênios, termos de cooperação, acordos e protocolos de intenções do sistema SECTI, por instituição parceira. Pedido do usuário em 2026-10-26.

- **Fonte:** o Diário carregado. Extrato do instrumento (`INSTRUMENTO/PARTES/OBJETO`) e portaria que designa gestor, fiscal ou coordenador do acordo. Muitos convênios com municípios só aparecem na portaria.
- **Fica de fora:** estágio, doação, acordo de não divulgação, comodato e contratos (esses estão em `/contratos`).
- **Extrator:** `tools/doerj_acordos.py` (`--carregar`, `--desde`, `--ate`), tabela `acordo_instrumento` (migração 033). Carga por janela, transacional e idempotente; o cron recarrega a janela diária.
- **Prazos:** acordos de extrato com término lido já aparecem em `/prazos`, porque o leitor de prazos grava todo extrato em `ato_prazo`. Portaria não traz prazo.
- **Prova:** `python -m unittest tests.test_doerj_acordos`; `DOERJ_PORT=3307 php tests/provar_acordos.php` (consulta, filtros, rota HTTP, escape).
- **Limites:** classificação automática, sem amostra independente medida. O mesmo parceiro escrito de formas diferentes pode virar duas linhas (só município é unificado). Não verifica se o acordo continua em vigor.
- **Medida local em 2026 (706 matérias SECTI):** 107 registros de extrato, 31 de portaria, 8 municípios. Dos 72 acordos de extrato com término, 65 chegam a `/prazos` (o resto é deduplicação por processo).
