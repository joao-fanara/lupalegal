# Recarga histórica do IOERJ — relatório para revisão independente

**Data:** 19/12/2026
**Branch local:** `feat/t26-beneficio-doacao`
**Destino da revisão:** Claude, com pareceres complementares de Codex e DeepSeek antes de qualquer publicação
**Estado:** correção publicada e validada em produção em 19/12/2026; recarga real ainda não executada

## 1. Resumo executivo

A recarga histórica de 2015 a 2026 parou após 46 minutos, com `ultimo_dia=2016-02-10`. Em 11/02/2016, a Parte I do Poder Executivo foi baixada, mas a Parte IB veio como `text/html`, com 57 bytes, em vez de um PDF válido. O downloader terminou com código 1 e `Recarga.um_dia()` abortou o intervalo por causa de `subprocess.run(..., check=True)`. O caso de duas Partes I em 2024 não chegou a ser processado.

A correção local diferencia falhas de cadernos principais e auxiliares. Somente falhas exclusivamente auxiliares podem ser toleradas pela recarga histórica, e apenas se uma Parte I válida estiver disponível. Falha na Parte I ou na listagem do dia continua obrigatória. O cron diário não foi flexibilizado.

Os testes focados, a integração local, a suíte completa e o CI em Linux passaram. As duas divergências anteriores do `archify` foram resolvidas sem contornar sua trava: primeiro a correção foi commitada, depois os artefatos foram regenerados e verificados. O deploy seletivo dos dois scripts foi feito com backup e validado no servidor; a recarga real não foi iniciada.

## 2. Limites do trabalho já feito

- Nenhuma recarga real foi executada depois da correção.
- A branch foi enviada ao GitHub; o workflow `Qualidade` `50502560521` terminou com sucesso.
- O deploy foi seletivo: somente `tools/doerj_download.py` e `tools/doerj_recarga.py`.
- Os hashes anteriores de produção eram idênticos ao pai de `069ab12`; não houve divergência nesses arquivos.
- O backup `~/doerj-var/backups/recarga-codigo-20261219-121723` preserva os dois scripts anteriores e o estado histórico.
- Autotestes e ensaio de 11–12/02/2016 passaram no Python 3.9.25 do servidor; o estado histórico manteve o mesmo hash.
- A pasta `artigos/` permaneceu não rastreada e fora do pacote.
- Os testes de integração usaram somente MySQL local e descartável.
- O parecer externo sobre o diff continua pendente: o consolidado fornecido não analisava a correção.

Commits já existentes na branch:

- `4da49cf` — reconciliação do checkout com a produção;
- `0e971b4` — regeneração do archify e sincronização da auditoria;
- `96ac5ea` — incorporação do diagnóstico documental originalmente registrado em `ca5be26`.

## 3. Decisão técnica implementada

### 3.1 Códigos de saída do downloader

`tools/doerj_download.py` agora classifica o resultado assim:

| Código | Significado | Conduta da recarga histórica |
|---|---|---|
| 0 | Nenhuma falha | Segue normalmente |
| 1 | Falha na Parte I, na listagem ou resultado principal indeterminado | Aborta |
| 2 | Somente cadernos auxiliares falharam | Segue somente se houver Parte I disponível; grava incidente |

São consideradas principais:

- falha ao listar os cadernos do dia;
- falha de PDF cujo nome normalizado começa com `parte-i-poder-executivo`.

As demais falhas de cadernos selecionados são auxiliares. A tupla pública de `baixar()` continua `(gravados, pulados, falhas)`; o detalhe opcional `detalhes["principais"]` evita quebrar chamadas existentes.

### 3.2 Conduta da recarga

`tools/doerj_recarga.py`:

- captura `CalledProcessError` do downloader;
- relança código 1, códigos desconhecidos e código 2 sem Parte I;
- tolera apenas código 2 com Parte I disponível;
- registra dia, etapa, código de saída e detalhe em `incidentes`;
- preserva os incidentes no JSON de estado e na retomada.

### 3.3 Cron diário preservado

O cron continua usando `check=True`: qualquer código diferente de zero, inclusive o novo código 2, continua sendo falha. A tolerância é exclusiva da recarga histórica e não altera o fluxo diário.

## 4. Arquivos da correção

- `tools/doerj_download.py` — classificação das falhas e códigos de saída;
- `tools/doerj_recarga.py` — tolerância restrita, registro e retomada de incidentes;
- `tests/test_doerj_recarga.py` — regressões da recarga, do downloader e do CLI em subprocesso;
- `tests/test_doerj_cron.py` — prova de que o cron diário continua rejeitando a saída 2;
- `REQUIREMENTS.md` — requisitos RF-REC-1 e RF-REC-2;
- `ARCHITECTURE.md` — política de erro e persistência de estado;
- `STEPS.md` — histórico da intervenção e validação;
- `docs/revisao-recarga-historica.md` — este relatório.

Não houve mudança de score, peso, fator, limiar, regra de casamento, tela, rota, esquema de banco ou migração. Por isso, esta correção não exige atualização conceitual do manual do painel.

## 5. Provas executadas

### Aprovadas

- `python -m unittest tests.test_doerj_recarga tests.test_doerj_cron`
  - **30 testes, 1 ignorado, OK**.
  - Cobre falha auxiliar em 11/02/2016, processamento do dia seguinte, persistência dos incidentes, ausência de Parte I, falha de uma Parte I mesmo com outra presente e dia sem edição.
- `python tools/doerj_download.py --autoteste`
  - **OK**.
- `python tools/doerj_recarga.py --autoteste`
  - **OK**.
- `python tests/provar_recarga_janela.py`
  - **2 testes, OK**, no MySQL local descartável.

Os testes novos também verificam:

- Parte I válida + Parte IB inválida → uma falha, zero falhas principais, código 2;
- duas Partes I, uma válida e outra inválida → uma falha principal, código 1;
- código 1 com algum PDF principal presente → a recarga ainda aborta;
- entrypoint real em subprocesso → sucesso 0, falha auxiliar 2, falha principal 1 e falha de listagem 1;
- downloader com saída 2 no cron diário → `CalledProcessError`, sem backup ou contagem.

### Suíte completa atual — verde

`python -m unittest discover -s tests`

Resultado observado depois dos commits `069ab12` e `b38d6cf`:

- **714 testes executados**;
- **1 ignorado** no Windows (`fcntl`);
- **nenhuma falha**.

Também passaram:

- `python tools/archify_painel.py --verificar` — “archify em dia com o código”;
- `python tools/auditoria_painel.py --verificar` — 34 arquivos e 88 desenhos;
- `python -m pytest tests/test_modelo_retroativo.py -q` — 13 testes;
- seis autotestes Python, LGPD, vocabulário, contraste, textos PHP, menu, fluxos, PLOA e auditoria;
- nova execução dos 2 testes de integração da recarga.

Log final: `working files/reconciliacao-local/unittest-recarga-final.log`. As duas falhas anteriores do archify ocorreram porque o código citado ainda não estava commitado; foram resolvidas pelo commit e pela regeneração, sem desabilitar a verificação.

### Validação de produção — aprovada

- CI `Qualidade` `50502560521`: sucesso em Ubuntu 24.04/Python 3.9.
- Hashes instalados: `0aa6ade5…` no downloader e `bf30871f…` na recarga, iguais ao commit `069ab12`.
- Autotestes do downloader e da recarga no servidor: OK.
- Ensaio de 11–12/02/2016: plano correto, sem escrita no banco.
- Estado histórico preservado; backup anterior disponível para rollback.
- `https://doerj.rio/` e `https://lupalegal.rio/`: HTTP 200; `/painel/` sem sessão: HTTP 403.

## 6. Revisão solicitada ao Claude

Favor revisar o diff real dos três arquivos de código/teste e responder de forma objetiva:

1. A classificação por nome do caderno é suficiente para garantir que nenhuma falha principal seja rebaixada indevidamente?
2. Há algum caminho em que PDF antigo ou residual possa fazer um dia ser considerado válido incorretamente?
3. A preservação de `incidentes` no estado é segura diante de JSON ausente, inválido, antigo ou parcialmente preenchido?
4. O comportamento de códigos diferentes de 0, 1 e 2 continua obrigatório em todos os caminhos?
5. Os testes provam o contrato real do processo ou há alguma simulação que esconda uma falha de integração?
6. É necessário acrescentar uma prova de subprocesso real para o CLI do downloader antes da publicação?
7. É necessário testar explicitamente falha de listagem e intervalos com vários dias, misturando dias normais, auxiliares e principais?
8. O pacote mínimo de produção pode conter somente os dois scripts de `tools/`, sem migração ou alteração do cron?
9. Qual procedimento de backup e rollback é suficiente para esses dois arquivos e para o estado da recarga?
10. Você aprova, aprova com ressalvas ou rejeita a correção? Justifique com referências a funções e testes concretos.

**Não alterar produção, não executar a recarga completa e não apagar estado existente durante essa revisão.**

## 7. Pareceres complementares recomendados

Estas consultas ainda precisam ser feitas; este relatório não afirma que outro agente já revisou ou aprovou a correção. Em 19/12/2026 foi recebido `docs/consolidado-sessoes-2026-12-19.md`, mas ele é um consolidado anterior: confirma o diagnóstico da parada, ainda pergunta se a falha auxiliar deve ser tolerada e não analisa os códigos 0/1/2, o diff ou os testes novos. Portanto, não constitui o parecer solicitado nesta seção.

### Codex — testes e falsos negativos

Solicitar uma revisão focada em:

- testes de subprocesso para os códigos 0, 1 e 2;
- falha de listagem;
- múltiplos dias e retomada;
- arquivos residuais de execuções anteriores;
- preservação e duplicação de incidentes;
- prova de que o cron diário rejeita código 2.

### DeepSeek — operação em Linux e hospedagem

Solicitar uma revisão focada em:

- compatibilidade com o Python e o shell do servidor;
- trava do cron e janela de execução;
- retomada a partir do estado existente;
- limites de CPU e processos por dia/mês;
- backup, restauração e rollback dos dois scripts;
- leitura operacional dos incidentes ao final da recarga.

Os três pareceres devem ser reconciliados antes do deploy. Discordância sobre perda ou aceite indevido de uma Parte I deve ser tratada como bloqueadora.

## 8. Sugestões antes da publicação

1. **Fechar a revisão de código primeiro.** Resolver qualquer ressalva sobre classificação, arquivos residuais e contrato de saída antes de iniciar a recarga real.
2. **Prova de CLI por subprocesso — concluída.** O entrypoint real foi exercitado com a rede simulada e confirmou sucesso 0, falha auxiliar 2 e falhas principal/de listagem 1. Também foi provado que o cron diário aborta com saída 2.
3. **Falha de listagem — coberta.** O caso explícito entrou na prova de subprocesso e retorna código 1, sem ser rebaixado a falha auxiliar.
4. **Archify e suíte — concluídos localmente.** Depois do commit autorizado, archify/auditoria foram regenerados e a suíte completa passou com 714 testes, 1 ignorado e nenhuma falha.
5. **CI em Linux — concluído.** O workflow `50502560521` passou, incluindo o teste de trava que o Windows ignora.
6. **Deploy seletivo — concluído.** Somente os dois scripts foram enviados, com backup e sem arrastar `artigos/`, dados locais ou mudanças não relacionadas.
7. **Executar primeiro uma janela real mínima.** Validar 11–12/02/2016 em ambiente controlado, conferindo PDF, texto, carga, código de saída, incidente e continuação para o dia seguinte.
8. **Validar separadamente o caso de 2024.** Conferir as duas Partes I, inclusive a hipótese de uma válida e outra inválida; uma não pode mascarar a falha da outra.
9. **Só então retomar 2015–2026.** Preservar o estado existente, acompanhar logs e revisar todos os incidentes antes de declarar o intervalo concluído.
10. **Manter rollback simples.** Guardar os dois scripts anteriores e uma cópia do estado da recarga; rollback de código não deve apagar dados nem incidentes já gravados.

## 9. Portões obrigatórios para produção

- [ ] Parecer do Claude registrado e ressalvas resolvidas.
- [ ] Revisões complementares de testes e operação concluídas.
- [x] Testes de CLI, listagem e preservação do comportamento do cron implementados e verdes.
- [x] Correção e documentação versionadas em commit autorizado (`069ab12`).
- [x] Archify e auditoria regenerados sem contornar a trava de commit (`b38d6cf`).
- [x] Suíte completa local verde: 714 testes, 1 ignorado e nenhuma falha.
- [x] Pipeline de qualidade em Linux verde (`50502560521`).
- [x] Pacote seletivo, backup e rollback revisados; deploy validado no servidor.
- [ ] Janela real mínima de 11–12/02/2016 validada.
- [ ] Caso de 2024 validado.
- [ ] Recarga completa e incidentes revisados antes do encerramento.

## 10. Decisão recomendada agora

**Correção publicada; não iniciar a recarga completa automaticamente.** O deploy e as validações de código terminaram. A próxima etapa é obter o parecer externo do diff e, com autorização operacional, executar primeiro a janela real de 11–12/02/2016, conferir os incidentes e o caso de 2024, e só então retomar o intervalo completo.
