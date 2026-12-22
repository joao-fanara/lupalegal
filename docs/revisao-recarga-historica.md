# Recarga histórica do IOERJ — relatório para revisão independente

**Data:** 19/12/2026
**Branch local:** `feat/t26-beneficio-doacao`
**Destino da revisão ainda pendente:** Claude, com pareceres complementares de Codex e DeepSeek antes da recarga histórica
**Estado:** recarga tolerante e ajuste do extrator publicados e validados em produção; recarga completa não executada; revisão externa independente pendente

## 1. Resumo executivo

A recarga histórica de 2015 a 2026 parou após 46 minutos, com `ultimo_dia=2016-02-10`. Em 11/02/2016, a Parte I do Poder Executivo foi baixada, mas a Parte IB veio como `text/html`, com 57 bytes, em vez de um PDF válido. O downloader terminou com código 1 e `Recarga.um_dia()` abortou o intervalo por causa de `subprocess.run(..., check=True)`. O caso de duas Partes I em 2024 não chegou a ser processado.

A correção local diferencia falhas de cadernos principais e auxiliares. Somente falhas exclusivamente auxiliares podem ser toleradas pela recarga histórica, e apenas se uma Parte I válida estiver disponível. Falha na Parte I ou na listagem do dia continua obrigatória. O cron diário não foi flexibilizado.

Os testes focados, a integração local, a suíte completa e o CI em Linux passaram. As duas divergências anteriores do `archify` foram resolvidas sem contornar sua trava: primeiro a correção foi commitada, depois os artefatos foram regenerados e verificados. O deploy seletivo dos dois scripts da recarga foi feito com backup e validado no servidor. Depois, o caso adicional de 23/05/2024 exigiu um ajuste do extrator, também testado em PDFs reais, enviado ao GitHub, aprovado no CI `50524201761` e publicado seletivamente. A recarga real não foi iniciada em nenhuma das etapas.

## 2. Limites do trabalho já feito

- Nenhuma recarga real foi executada depois da correção.
- A branch foi enviada ao GitHub; o workflow `Qualidade` `50502560521` terminou com sucesso.
- O deploy foi seletivo: somente `tools/doerj_download.py` e `tools/doerj_recarga.py`.
- Os hashes anteriores de produção eram idênticos ao pai de `069ab12`; não houve divergência nesses arquivos.
- O backup cópia de segurança privada preserva os dois scripts anteriores e o estado histórico.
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

Estas consultas ainda precisam ser feitas; este relatório não afirma que outro agente já revisou ou aprovou a correção. Em 19/12/2026 foi recebido um consolidado das sessões, mas ele é um consolidado anterior: confirma o diagnóstico da parada, ainda pergunta se a falha auxiliar deve ser tolerada e não analisa os códigos 0/1/2, o diff ou os testes novos. Portanto, não constitui o parecer solicitado nesta seção.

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

Os três pareceres permanecem pendentes e devem ser reconciliados antes da recarga histórica completa. O deploy do código foi realizado sob autorização operacional explícita, com revisão local, testes e CI verdes, mas isso não equivale a aprovação externa. `claude`, `codex`, `deepseek` e `gh` não estavam disponíveis nesta sessão. Discordância posterior sobre perda ou aceite indevido de uma Parte I deve ser tratada como bloqueadora para a recarga.

## 8. Sugestões e portões para a recarga histórica

1. **Concluir a revisão externa independente.** Resolver qualquer ressalva sobre classificação, arquivos residuais, contrato de saída e ordenamento do extrator antes de iniciar a recarga real. O deploy já feito não substitui esse parecer.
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
- [x] Janela real mínima de 11–12/02/2016 validada em downloads isolados e MySQL local descartável.
- [x] Casos de 2024 validados: duas Partes I em 15/01, mistura adicional em 23/05 corrigida e caso original de 27/11 confirmado.
- [x] CI `50524201761` verde para `58f48a4` e deploy seletivo do ajuste do extrator validado no servidor.
- [ ] Recarga completa e incidentes revisados antes do encerramento.

## 10. Decisão e estado atual

**Correção da recarga e ajuste do extrator publicados; não iniciar a recarga completa automaticamente.** A janela real de 2016, as duas Partes I de 15/01/2024 e os casos de 23/05 e 27/11/2024 foram executados somente em downloads isolados e MySQL local descartável. O caso de 23/05 revelou que terminar sem erro não bastava: o texto ainda estava misturado. O ajuste tem regressão, preserva os 241 IDs e separa os três atos reais. O CI `50524201761` passou e somente `tools/doerj_extrair.py` foi implantado, sem carga em produção. A recarga completa continua bloqueada por autorização operacional específica, plano de backup/rollback de dados e revisão externa independente ainda pendente.

## 11. Validação real isolada e segundo ajuste — 19/12/2026

O arnês não rastreado `working files/recarga-validacao-20261219/validar_janela_real.py` cria um banco com todas as migrações, usa diretórios novos por execução, roda `Recarga.tudo()`, valida o estado e remove o banco no final. Não lê `config/config.php` nem acessa o banco de produção.

| Janela | PDFs principais | Matérias/corpos | Resultado |
|---|---:|---:|---|
| 11–12/02/2016 | 2 | 229 | Passou; Parte IB inválida em 11/02 gerou incidente e 12/02 foi processado |
| 15/01/2024 | 2 | 240 | Passou; sequências 1 e 2, metadados e corpos preservados |
| 23/05/2024 | 1 | 241 | Passou após o ajuste; três atos reais separados e conferidos no banco |
| 27/11/2024 | 1 | 236 | Caso original confirmado; GSI/DGAF 18 e SEIOP 806 separados no banco |

O caso real de 2024 era **23/05/2024**, não 15/01. Antes do ajuste, a Resolução SETD 42 e a Resolução SEIOP 651 continuavam misturadas apesar da carga terminar. A regressão sintética foi escrita antes da correção e falhou com a lógica anterior. `ordenar_por_colunas()` agora diferencia uma nova rodada de matérias somente quando os dois sinais estão presentes: conteúdo abaixo do `Id:` da terceira coluna, nas colunas anteriores, e outro `Id:` nessas colunas. O prefixo até o primeiro marcador e as páginas fora desse padrão continuam ordenados geometricamente; o sufixo desse padrão preserva a ordem do PDF.

Na edição real de 23/05, os 241 identificadores foram preservados e somente os dois textos envolvidos mudaram: SETD 42 ficou em `2567912`, SEIOP 651 em `2568101` e a Portaria EMOP 1.220 permaneceu separada em `2567946`. A recarga descartável final confirmou esses três conteúdos no banco. O caso original de **27/11/2024**, identificado nos comentários remotos preservados, também foi confirmado no banco descartável: 236 matérias/corpos, GSI/DGAF 18 em `2610099`, SEIOP 806 em `2610170` e o ato de Transformação Digital em `2610228`, sem mistura. A suíte completa terminou com **714 testes, 1 ignorado, OK**; o modelo retroativo passou com **13 testes** e os sete autotestes Python passaram. O CI `Qualidade` `50522859139` terminou com sucesso para `8360124`.

**Não executado:** nenhuma recarga no banco de produção, nenhuma alteração/apagamento de dados, nenhuma mudança no cron diário. **Pendente:** revisão externa independente e autorização específica para qualquer recarga em produção.

## 12. Deploy definitivo do extrator — 19/12/2026

O pacote foi fechado na branch `feat/t26-beneficio-doacao`, HEAD `58f48a43564261c8e7af6aca4530ec43c3583655`:

- `3e7f182` — correção do ordenamento e regressão;
- `8360124` — regeneração do archify e da auditoria;
- `dd94c79` — comentários remotos preservados e confirmação de 27/11;
- `58f48a4` — rastreabilidade final.

O workflow definitivo `Qualidade` `50524201761` terminou com sucesso. Em produção, **somente `tools/doerj_extrair.py` foi substituído**. O SHA-256 local e remoto ficou `fefdfdc03d9732ac13eff9b840f655053e3d3c2fe072d89af5f64b62472db762`, e o autoteste executado no servidor respondeu `autoteste: tudo certo`.

O backup anterior está em cópia de segurança privada. O estado histórico manteve o SHA-256 `08e96312a2a27911f392899e3df86d73bb994ab52bf50661d98ac75b5898e463` antes e depois do deploy. `doerj.rio/` e `lupalegal.rio/` responderam HTTP 200; `/painel/` redirecionou para `https://lupalegal.rio/painel/` e terminou em 403 sem sessão.

O rollback de código é restaurar o extrator desse backup, sem apagar dados ou incidentes. Não houve execução da recarga histórica, escrita no banco de produção ou alteração do cron diário. A revisão externa independente deste diff continua pendente: o consolidado anterior do Claude não analisou estas mudanças, e `claude`, `codex`, `deepseek` e `gh` não estavam disponíveis nesta sessão.

## 13. Bloqueio independente da identidade por GUID — 21/12/2026

**Feito localmente em worktree isolado, sem publicação.** O worktree
`worktree t26-bloqueio-guid` (branch `fix/t26-bloqueio-guid`) parte de
`9c3a86b7a07c5d5358231bd94f1e9c3763e55f27`; checkout principal, cron diário, produção e o patch candidato `f8a1fd1`
ficaram intocados. O patch não está no objeto local (a consulta a `git cat-file` falhou com código 128), não foi
buscado e não foi reimplementado.

A recarga baixa em pasta limpa e o nome do PDF, de onde sai `sequencia`, segue a ordem da listagem. O carregador
procurava a edição por `(data_pub, caderno_slug, sequencia)` e atualizava `guid` com `COALESCE(guid_novo, guid)`.
Com duas Parte I de 15/01/2024 em ordem trocada, isso poderia sobrescrever o GUID oficial e pendurar os atos no
`edicao_id` errado.

A trava `--trava-guid-oficial` é acionada somente por `Recarga.um_dia()`. Ela exige ficha lateral com GUID no formato
oficial, confere todos os JSONLs do lote contra o banco antes da primeira escrita e só aceita linha existente quando
o par GUID × sequência coincide. Divergência, colisão, GUID ausente na ficha ou GUID sintético legado param o lote
com código 1, sem escrita e sem avançar `ultimo_dia`; o caminho autorizado atualiza `edicoes` sem atribuir `guid`.
Não houve migração. O desenho e as alternativas estão em
`docs/superpowers/specs/2026-12-21-trava-guid-recarga-design.md`.

As provas novas estão em `tests/test_doerj_recarga_guid.py`, com MySQL local descartável e fixtures sem dados
pessoais: duas Parte I de 15/01/2024 em ordem trocada e snapshot inalterado; colisão de GUID antes de escrever o
restante do lote; ficha sem GUID e legado com GUID sintético; atualização coerente preservando o GUID; inserção de
sequência nova. `tests/test_doerj_recarga.py` prova que a recarga histórica entrega a opção ao carregador.

Resultados da rodada: **721 testes, 1 ignorado no Windows (`fcntl`), 0 falhas**; **6 testes de integração** da trava;
**37 testes focados** de recarga, cron e trava; autotestes da recarga e do carregador OK; `python
tools/archify_painel.py --verificar` respondeu “archify em dia com o código”; Node 24.20.0, archify 3.3.5 e Chrome
159.0.8154.108 presentes. A primeira execução sem `PYTHONUTF8=1` reproduziu uma falha preexistente de decodificação
em teste de subprocesso do Windows; com UTF-8 passou, sem alterar o teste para esconder a condição. **Não executado:**
recarga real, deploy, push, escrita em produção ou qualquer alteração do cron diário. A revisão externa e os demais
portões de produção da seção 9 continuam pendentes.

## 14. Integração local da trava de GUID à retomada segura — 21/12/2026

As duas entregas locais foram integradas no terceiro worktree
`worktree t26-integracao-recarga` (branch `integracao/t26-recarga-guid`), filho da
base `83fb7cfeb4e771e6c4d4771c0707525646896878`; o cherry-pick de `0017889…` produziu `ccc246f…`. Os worktrees
anteriores e o checkout principal não foram alterados.

`Recarga.um_dia()` mantém os diretórios temporários novos por tentativa, a conferência integral de PDF/ficha,
checkpoint atômico, leitura validada e retomada de derivados, agora chamando obrigatoriamente o carregador com
`--trava-guid-oficial`. Um conflito de identidade levanta `CalledProcessError` antes da escrita; os temporários são
removidos pelo contexto e resíduos antigos das pastas não são reutilizados. O cron diário segue sem a trava.

O novo `tests/test_doerj_recarga_integrada.py` executa o fluxo completo em MySQL descartável (seis testes): duas
Partes I em ordem trocada, colisão, GUID sintético legado e ficha nova sem GUID, todos sem alterar bytes do
checkpoint nem o snapshot de edições/atos/corpos/classificações; caminho aceito com atualização de ementas/corpos e
GUIDs preservados; e retomada de mês que refaz os derivados de janeiro, não repete o dia concluído, processa fevereiro
e fica idempotente depois de concluída. O teste substitui apenas a rede do downloader; extrator, classificador e
carregador são os processos reais. Na retomada, os derivados do mês e os dois passos finais são substituídos por
serem outro recorte; no Windows, `com_trava` é chamado diretamente porque `fcntl` não existe.

Resultado: **740 testes, 1 ignorado (`fcntl`), 0 falhas**; 6 testes integrados novos e 56 nos grupos focados;
Archify, auditoria e fluxos verdes, sem regeneração porque as linhas citadas não mudaram. Riscos remanescentes estão
em `docs/recarga-retomada-segura.md`: não há exclusão mútua da recarga inteira, o preflight e a escrita usam conexões
e transações diferentes com revalidação por arquivo, uma falha concorrente pode surgir depois de escritas anteriores,
e a recusa não guarda cópia forense dos temporários. Produção, recarga real, push, deploy, CI Linux e leitura de
configuração/backups de produção não foram acionados.

## 15. Trava do intervalo e transação única por dia — 21/12/2026

As duas pendências da seção anterior foram fechadas localmente no quarto worktree
`worktree t26-recarga-transacional`, branch `integracao/t26-recarga-transacional`,
sobre `c2effbfe30f003c23e0dc19dccbe5a1b3205f67b`; os três worktrees anteriores e o checkout principal não foram
alterados.

`Recarga.tudo()` mantém `recarga.lock` durante toda a execução histórica (`msvcrt.locking` no Windows,
`fcntl.flock` no POSIX). A segunda recarga na mesma pasta recebe `RecargaEmAndamento` (CLI 75) antes de estado ou
banco; `com_trava()` e `cron.lock` continuam por dia/etapa e o cron diário não foi alterado. Na carga histórica,
`carregar_historico()` usa uma conexão e uma transação: valida todos os JSONLs com `SELECT … FOR UPDATE`, grava todos
pelo mesmo cursor e faz um único `commit`; qualquer exceção executa `rollback` do dia inteiro. O caminho diário sem
`--trava-guid-oficial` continua por arquivo e `conferir_lote_historico()` ficou apenas como diagnóstico somente leitura.

Provas novas: a primeira `Recarga.tudo()` foi pausada nos derivados depois de gravar o dia e o checkpoint; a segunda
recebeu `RecargaEmAndamento`, não baixou/derivou e não mudou snapshot nem checkpoint; a primeira concluiu e a chamada
seguinte não repetiu o dia. A trava também foi testada entre dois processos reais e após exceção. Um gatilho MySQL
forçou o segundo arquivo a falhar no `UPDATE atos` depois de o primeiro já ter escrito na transação: código 1,
mensagem de reversão e snapshot anterior (edições, atos, corpos, naturezas e ramos) intacto. Removido o gatilho, duas
tentativas seguidas atualizaram os dois arquivos e mantiveram exatamente duas linhas em `edicoes`, `atos` e
`ato_corpo`. Os cenários de ordem trocada, colisão, GUID sintético e GUID ausente continuam recusados.

Resultado local: **744 testes, 1 ignorado (`fcntl`), 0 falhas**; grupo focado de recarga/GUID/fluxo/cron com
**60 testes, 1 ignorado**; `tests.test_doerj_recarga_integrada` com **7 testes**; Archify, auditoria e fluxos verdes
sem regeneração (linhas citadas inalteradas). Limites: execução Windows/Python 3.14 pelo ramo `msvcrt.locking`; o ramo
`fcntl.flock`, o teste de trava POSIX e o CI Linux/Python 3.9 não foram executados. A trava é por `--trabalho`, não
global entre pastas diferentes no mesmo banco; o cron diário pode rodar nos intervalos entre etapas. `FOR UPDATE` e
índices únicos protegem a transação histórica contra outros escritores por bloqueio/erro do InnoDB, sem retentativa
automática; o custo de locks de um dia inteiro não foi medido no acervo real. Queda entre commit do banco e gravação
do checkpoint reexecuta o dia (idempotente, sem transação distribuída). Permanecem os portões de produção e os riscos
detalhados em `docs/recarga-retomada-segura.md`; a decisão técnica e as fontes consultadas estão em
`docs/superpowers/specs/2026-12-21-recarga-trava-transacao-design.md`.
