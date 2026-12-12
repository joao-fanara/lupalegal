# Registro de mudanças

O registro detalhado do desenvolvimento até 07/12/2026 ficou no repositório
privado de origem, que guarda também a operação do servidor. Daqui em diante,
cada mudança que vale para o projeto é registrada aqui, com a data e o que mudou
de verdade (não o que se pretendia fazer).

## Próximas fases — TCE-RJ (plano de 12/12/2026, a partir do parecer externo)

Requisitos RF-TCE-P0 a RF-TCE-11 em [REQUIREMENTS.md](REQUIREMENTS.md); decisões AD-TCE-2 a AD-TCE-6 em [ARCHITECTURE.md](ARCHITECTURE.md). **Nada deste plano entra no score**, em nenhuma fase.

| Fase | Item | Prioridade | Depende de | Conclui quando | Status |
|---|---|---|---|---|---|
| P0 | Coletor (parcial, inconsistente, fila), classificador (falsos positivos do parecer), CPF, rótulos e texto copiado | P0 | — | testes de regressão verdes; votos das 15 empresas reclassificados e comparados com a versão anterior; publicado nos dois repositórios | código pronto (b850241); reclassificação e publicação pendentes |
| P0 | Painel mínimo de cobertura (RF-TCE-4) | P0 | coletor do P0 | prova HTTP com contagens de banco conhecido | implementado: `/painel/tcerj`, `Empresas::coberturaTcerj`, prova HTTP com cenário de 4 raízes; aplicação em produção pendente |
| 1 | Medida e resultado separados (RF-TCE-5), migração com `resultado` e `versao_classificador` | P1 | P0 | um teste por resultado; `indeterminado` como padrão; 15 empresas reclassificadas | pendente |
| 1 | Agrupamento por processo, em ordem cronológica, sem propagar revogação (RF-TCE-6); rever `sem_repeticao` | P1 | resultado | prova HTTP com processo de aplicação e revogação | pendente |
| 1 | Linha do tempo com tipo de data e nível de vínculo (RF-TCE-7) | P1 | resultado (para o rótulo) | testes de `linhaDoTempo`; TCE-RJ ausente na página pública | pendente |
| 1 | Experimento dos 20 PDFs, incluindo documentos classificados como menção (RF-TCE-8) | P1 | P0 | `docs/tcerj-pdfs-experimento.md` com a decisão sobre a fase 2 | pendente |
| 1 | Validação contínua: 30 aleatórios por lote, casos difíceis à parte, versão registrada (RF-TCE-9) | P1 | `versao_classificador` | primeiro lote conferido e registrado | pendente |
| 2 | Processamento único por GUID (RF-TCE-11, estudo) | P2 | experimento dos PDFs | decisão registrada | pendente |
| 2 | Ligação documental voto ↔ contrato pelo PDF (insight "o que a Administração fez depois") | P2 | GUID único; o experimento mostrar SEI recuperável | linha do tempo com vínculo `documental` em casos reais | pendente |
| 2 | Visão por órgão com contagens distintas (RF-TCE-10) | P2 | resultado | prova com documento de duas raízes | pendente |
| 3 | Exposição relativa da empresa (processos por contratos, com intervalo) | P3 | validação com precisão medida | — | adiado: denominador pequeno amplia o erro do classificador |
| 3 | Base de precedentes por assunto | P3 | PDFs processados | — | adiado: o TCE-RJ já oferece a busca textual |
| 3 | Observatório de consistência decisória (forma preferida da lente do controle externo) | P3 | acervo coletado por processo, não por CNPJ | — | adiado; ver a lente em REQUIREMENTS.md |
| 3 | Pista por nome da empresa (sem CNPJ no trecho), separada e sujeita à confirmação | P3 | validação | — | adiado |
| — | CNPJ alfanumérico em todo o projeto (SIGA, Diário, sanções, cadastro, TCE) | P1 | — | regex e colunas aceitam o novo formato, com teste | pendente, tarefa à parte do módulo |

**Dúvidas e decisões pendentes (TCE-RJ):**

1. Quem faz a conferência independente periódica da validação contínua, e de quanto em quanto tempo (proposta: uma segunda pessoa a cada 4 lotes).
2. O que é um "lote" de validação: proposta, os documentos coletados numa semana de cron, sem passar de um lote por versão do classificador.
3. A sigla do relator sai da visão inicial, como o parecer sugere? Hoje aparece na linha do documento.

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
