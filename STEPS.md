# Registro de mudanças

O registro detalhado do desenvolvimento até 07/12/2026 ficou no repositório
privado de origem, que guarda também a operação do servidor. Daqui em diante,
cada mudança que vale para o projeto é registrada aqui, com a data e o que mudou
de verdade (não o que se pretendia fazer).

## Experiência de fiscalização — 12/12/2026

**Documentação concluída.** [Inspeção de 13 telas e recomendações](docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md) · [PDF](docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.pdf). **Piloto pendente de validação**, com prioridade P0 sugerida dentro do estudo. Comparar ficha de contrato e resumo no caso de possível sobreposição entre assinatura e impedimento. A sequência das fases do TCE-RJ permanece inalterada.

## Próximas fases — TCE-RJ (plano de 12/12/2026, a partir do parecer externo)

Requisitos RF-TCE-P0 a RF-TCE-11 em [REQUIREMENTS.md](REQUIREMENTS.md); decisões AD-TCE-2 a AD-TCE-6 em [ARCHITECTURE.md](ARCHITECTURE.md). **Nada deste plano entra no score**, em nenhuma fase.

| Fase | Item | Prioridade | Depende de | Conclui quando | Status |
|---|---|---|---|---|---|
| 0 | Coletor (parcial, inconsistente, fila), classificador (falsos positivos do parecer, citação própria), CPF, rótulos e texto copiado, testes de regressão | P0 | — | testes verdes; 161 documentos reais reclassificados (só 3 mudaram, corrigidos para `citacao`); publicado | código nos dois repositórios (lupalegal b850241, 2fb9146; portal ee283ca); produção pendente |
| 0 | Painel mínimo de cobertura, núcleo (RF-TCE-4) | P0 | coletor | prova HTTP com banco conhecido | implementado (`/painel/tcerj`); produção pendente |
| 0 | Cobertura, complemento: última consulta válida separada da tentativa, raízes que caíram de documentos > 0 para 0, descartados por formato, P95 da idade (RF-TCE-4) | P0 | migração em `tcerj_consulta` | prova HTTP com raiz que perdeu documentos e erro depois de consulta válida | implementado: migração 056, `/painel/tcerj` com tentativa x consulta válida, P95, quedas e descartes; produção pendente |
| 1a | Experimento dos 20 PDFs, 4 por grupo, com a matriz completa (RF-TCE-8) | P1 | fase 0 | `docs/tcerj-pdfs-experimento.md` com a taxa de mudança de classificação e a decisão AD-TCE-7 | pendente; primeiro da fase 1 |
| 1a | Linha do tempo integrada: tipos de data, três níveis de vínculo, filtros GET (RF-TCE-7) | P1 | fase 0 | testes de `linhaDoTempo`; TCE-RJ ausente na página pública | pendente |
| 1a | Validação contínua: 15 aleatórios + 15 dirigidos por lote, IA independente às cegas, segunda leitura, conferência humana periódica (RF-TCE-9) | P1 | `versao_classificador` (pode entrar na migração da fase 0) | primeiro lote conferido e registrado | pendente |
| 1b | Medida, resultado e papel separados, com os 9 casos sintéticos (RF-TCE-5) | P1 | decisão AD-TCE-7 (recorte ou PDF) | testes dos 9 casos; 15 empresas reclassificadas | pendente |
| 1b | Agrupamento cronológico por processo, sem propagar afastamento; deduplicação só na tela (RF-TCE-6) | P1 | RF-TCE-5 | prova HTTP com aplicação e afastamento no mesmo processo | pendente |
| 2 | Coleta uma vez por documento (AD-TCE-5, RF-TCE-11) | P2 | experimento favorável | decisão registrada; migração estrutural | pendente |
| 2 | Extração do PDF: SEI, contrato, dispositivo, partes, determinações e prazos, valores, referências | P2 | coleta por documento | campos extraídos com taxa medida na validação | pendente |
| 2 | Associação documental entre fontes (vínculo `contrato_confirmado` na linha do tempo) | P2 | extração | casos reais com vínculo confirmado | pendente |
| 2 | Visão por órgão com contagens distintas e a ressalva do jurisdicionado (RF-TCE-10) | P2 | RF-TCE-5 | prova com documento de cinco raízes | pendente |
| 3 | Acompanhamento do que a Administração fez depois das determinações (aditivos, prorrogações, novas contratações) | P3 | associação documental | — | pendente |
| 3 | Histórico de reformas e afastamentos por processo; monitoramento de determinações e prazos | P3 | extração (dispositivo, prazos) | — | pendente |
| 3 | Recorrência administrativa por órgão (o mesmo problema em várias empresas) | P3 | visão por órgão | — | pendente |
| 3 | Padrões institucionais: observatório de consistência decisória (forma preferida da lente do controle externo) | P3 | acervo por processo, não por CNPJ | — | visão estratégica |
| pesquisa | Exposição relativa ajustada (processos por contratos, com intervalo) | — | validação com precisão medida | — | adiado: denominador pequeno amplia o erro |
| pesquisa | Pesquisa de precedentes por assunto | — | PDFs processados | — | adiado: o TCE-RJ já oferece a busca textual |
| pesquisa | Pista por nome da empresa (sem CNPJ no trecho), separada e sujeita à confirmação | — | validação | — | adiado |
| pesquisa | Integração ao score | — | validação em escala (limite inferior de confiança acima de 98% nas classes usadas), conferência humana, vigência conhecida | — | fora de escopo por ora: o módulo inteiro fica fora do score |
| — | CNPJ alfanumérico em todo o projeto (SIGA, Diário, sanções, cadastro, TCE) | P1 | — | regex e colunas aceitam o novo formato, com teste | pendente, tarefa à parte do módulo |

**Dúvidas e decisões pendentes (TCE-RJ):**

1. Validação: qual IA faz a primeira leitura independente (outro modelo, numa sessão sem acesso às regras) e quem faz a conferência humana periódica, com que frequência (proposta: a cada 4 lotes).
2. O que é um "lote": proposta, os documentos coletados numa semana de cron, sem passar de um lote por versão do classificador.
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
