# Trava do intervalo histórico e transação única por dia

**Data:** 21/12/2026

**Base:** `c2effbfe30f003c23e0dc19dccbe5a1b3205f67b`, no worktree isolado
`t26-recarga-transacional` (branch `integracao/t26-recarga-transacional`).

## Situação

O fechamento anterior deixou dois riscos comprovados: cada etapa de `Recarga.tudo()` pegava apenas o `cron.lock`
diário, soltando-o entre dias e derivados; e o carregador histórico validava o lote em uma conexão de leitura,
fechava essa conexão e depois gravava cada JSONL na sua própria conexão e transação. Uma falha no segundo arquivo
podia deixar o primeiro confirmado, e uma escrita concorrente podia atravessar o intervalo entre a verificação e a
gravação.

O cron diário não pode ser alterado. A recarga também não deve bloquear o cron por horas segurando o `cron.lock`; o
comportamento existente de pegar essa trava somente ao redor de cada dia/etapa é intencional.

## Decisão para a trava exclusiva

Foi criado `recarga.lock`, na pasta de trabalho da recarga, com trava de sistema operacional não bloqueante:
`fcntl.flock` no POSIX e `msvcrt.locking` no Windows. `Recarga.tudo()` mantém essa trava durante toda a chamada
`_tudo()` — leitura do estado, dias, derivados, prazos, créditos e conclusão. Uma segunda recarga histórica na mesma
pasta recebe `RecargaEmAndamento` antes de ler ou escrever estado/banco; pela linha de comando, recebe a mensagem e
sai com código 75. A trava é liberada pelo sistema operacional no encerramento normal ou abrupto do processo; o
arquivo de uma byte pode permanecer no disco sem representar trava ativa.

A trava diária `cron.lock` continua sendo adquirida por `com_trava()` somente ao redor de cada dia e de cada etapa de
derivados. O `tools/doerj_cron.py` não foi alterado. A trava nova não bloqueia o cron diário nos intervalos entre
etapas; ela impede outra recarga histórica. O escopo é a pasta `--trabalho`: processos com pastas de trabalho
diferentes, apontando para o mesmo banco, não compartilham esse arquivo.

Alternativas descartadas:

- manter `cron.lock` durante toda a recarga: bloquearia o cron diário por horas e mudaria o comportamento operacional
  que o código atual preserva;
- criar trava apenas em memória: não vale entre processos;
- usar arquivo de PID sem trava do sistema operacional: deixa trava órfã após morte abrupta e exige recuperação
  insegura;
- usar `GET_LOCK` do MySQL durante todo o intervalo: exigiria manter uma conexão de banco viva durante horas e
  misturar a trava operacional com as conexões curtas de cada ferramenta. Fica como opção futura se for necessário
  coordenar pastas de trabalho distintas no mesmo banco.

A pesquisa curta no GitHub (21/12/2026) mostrou o mesmo padrão em bibliotecas mantidas: trava de arquivo pelo sistema
operacional em vez de PID, com `fcntl.flock`/`msvcrt.locking`, e retry limitado quando ocupada. Fontes consultadas:
[`_filelock.py` do specfuse/loop](https://github.com/specfuse/loop/blob/6a9e14c875e831ddbfd32632abc5c29ee4b632bf/specfuse/loop/_filelock.py#1),
[`lock.py` do amd/gaia](https://github.com/amd/gaia/blob/28f07e3070dca5637104c1004d8e8dcfafa8e7c9/src/gaia/daemon/lock.py#1)
e a [documentação de plataformas do portalocker](https://github.com/wolph/portalocker/blob/03ec0405a544082ad85e34af2988381409be7910/docs/platforms.rst#1).
Nenhum código foi copiado.

## Decisão para a transação do dia

A opção histórica `--trava-guid-oficial` agora chama `carregar_historico(caminhos, pasta_pdf)`:

1. os JSONLs, fichas e PDFs são lidos e as identidades são conferidas entre si antes de abrir o banco;
2. uma única conexão abre uma transação; `_conferir_contra_banco(..., trancar=True)` valida todos os arquivos com
   `SELECT ... FOR UPDATE` nas linhas de `edicoes` existentes por posição e por GUID;
3. cada arquivo é gravado pelo mesmo cursor e pela mesma transação, sem `commit` intermediário;
4. só depois de todos os arquivos terem sido gravados há um único `commit`. Qualquer exceção — conflito, erro de
   banco, violação de restrição — executa `rollback` e sai antes de imprimir sucesso.

Os índices únicos já existentes (`uq_edicao`, `data_pub × caderno_slug × sequencia`, e `uq_guid`) continuam sendo a
última barreira para inserções concorrentes. No caminho autorizado o `UPDATE` continua sem atribuir `guid`. O caminho
diário sem a opção preserva o carregamento arquivo a arquivo e o `doerj_cron.py` não foi tocado. A função
`conferir_lote_historico` fica apenas como diagnóstico somente leitura; não é chamada pelo carregador.

Alternativas descartadas:

- manter o preflight em conexão separada e apenas trocar a ordem das gravações: não fecha a janela entre leitura e
  escrita;
- usar uma transação por arquivo com compensação manual: complexa, não atômica e sujeita a falha no meio da
  compensação;
- gravar tudo em uma transação global da recarga inteira: contraria o recorte por dia, aumenta locks e não é
  necessário para o contrato de um dia.

A pesquisa no GitHub sobre transações MySQL reforçou que, em `REPEATABLE READ`, um `SELECT` comum lê um retrato e
uma escrita posterior pode agir sobre outra versão; leituras de verificação que vão anteceder escrita devem usar
`FOR UPDATE` ou outra barreira equivalente. Fontes:
[notas de transações e concorrência do enowxcli](https://github.com/enowdev/enowxcli/blob/38293fe1b096e6bf3646c7344c38786ed688f464/crates/enowx-core/skills/database-transactions/SKILL.md#1)
e [notas de deadlocks MySQL do ralph-loop](https://github.com/pageai-pro/ralph-loop/blob/e9c488467ff797523dbfeef20d04b187ee882ca0/.agent/skills/mysql/references/deadlocks.md#1).
Lock de linha não elimina espera ou deadlock: nesses casos o MySQL devolve erro e a transação é revertida; a nova
tentativa é idempotente pelas chaves naturais.

## Provas

- teste unitário da trava: segunda aquisição na mesma pasta falha, e a trava é liberada após exceção;
- duas `Recarga.tudo()` simultâneas no MySQL descartável, com a primeira pausada nos derivados depois de já ter
  gravado o dia: a segunda recebe `RecargaEmAndamento`, não baixa, não deriva, não muda estado nem snapshot; a
  primeira termina e uma terceira chamada não repete o dia concluído;
- conflito de GUID no lote é recusado e o snapshot permanece o anterior;
- gatilho MySQL faz o segundo arquivo falhar no `UPDATE atos` depois de o primeiro já ter escrito na transação:
  código 1, mensagem de rollback, snapshot anterior preservado; retirado o gatilho, duas tentativas seguidas
  atualizam os dois arquivos e mantêm exatamente duas linhas em `edicoes`, `atos` e `ato_corpo`;
- suíte completa e verificadores do Archify; limites Linux registrados porque a execução local é Windows.

Fora do escopo: recarga real, produção, SSH, configuração/backups/credenciais reais, push, deploy, migração de
esquema ou alteração do cron diário.
