# Registro de mudanças

## Mesa B — revisão P1–P3, cópia privada

Revisão independente tratada localmente, não publicada. Ressalva material curta visível na leitura e junto a fatores; família distinta; base vazia não aferível; referências IA abrem anotações citadas sem JS; nomes de links repetidos distintos; foco e margem sticky; minutas oferecidas apenas se a seção é emitida, utilizando o mesmo HTML gerado uma vez. Testes PHP e Chromium fictícios, pendentes revisão final, PHP 8.3, HTTP/MySQL real descartável, leitor de tela e outros navegadores.


## Mesa documental B — 25/12/2026 (reconstrução)

Base Git 6ef693fb. Reconstituída a versão equivalente após perda de scratch: componente, layout, testes e manual. Sem deploy, push, PR, banco real ou caso nominal. Testes locais: 21 provas de componente, 94 Leitura, 24 menu, 7 lints PHP 8.4.29, manual 5/5 e 113 pares de contraste. Chromium headless 156: oito combinações 320/390/1280/1440 nos dois temas, zero overflow, método/anotação com teclado sem JS, links e impressão preservados. CI PHP 8.3, HTTP/MySQL e revisão independente ainda pendentes.


## Modo sombra das cláusulas de habilitação — 24/12/2026

**Programa pronto e testado com casos inventados; não implantado e sem edital real lido.** Avaliação paralela em `sombra/`, desligada por padrão e
fora do aplicativo. Ver [docs/indicios/sombra-clausulas.md](docs/indicios/sombra-clausulas.md).

- **Feito:** programa, referência experimental congelada, testes pela linha de comando, prova de banco intacto no CI e pré-voo só leitura.
- **Pré-voo de 24/12/2026:** servidor com Python 3.9.25 e PyMuPDF 1.26.5; destino livre; nenhum leitor de cláusulas instalado.
- **Pendente, com João:** validar o isolamento, escolher de 3 a 5 editais, receber a lista de exclusões e definir quem opera o revisor.

## PLOA 2027: proposta e total aprovado pela Alerj — 22/12/2026

`/ploa` ganhou o comparativo dos totais do Estado; `/transparencia/secti/ploa`, o aviso de situação com link para ele. A
proposta por órgão e a série 2024–2027 não mudaram.

- **Conferido na fonte:** redação final do PL 8.378/2026 no DO Legislativo nº 229-A, 15/12/2026, p. 3 (arts. 5º e 6º; o texto
  publicado traz "Art. 6º Art. 5º"); votação em plenário em 17/12, no DO Legislativo de 18/12, p. 18; proposta no Volume I
  retificado (arts. 4º e 5º). A ficha da Alerj registra o autógrafo enviado ao Executivo em 18/12.
- **Sanção:** não localizada nas edições do Poder Executivo de 18, 21 e 22/12/2026.
- **Pendente:** anexos aprovados por órgão. A redação final cita os Anexos I a V, mas o Diário não os trouxe; a ficha do PL e o
  acervo da CGPOF só têm os Volumes I e II da proposta. As emendas não foram somadas para estimar valor por órgão.
- **Publicado em 22/12/2026:** seis arquivos, com a produção igual à base antes da troca, backup `ploa-aprovada-20261222.tgz` e
  hashes conferidos. No ar, `/ploa`, `?ano=2026` e a página da SECTI responderam 200 com o conteúdo esperado; o painel, o banco
  e o cron não foram alterados. CI verde no commit `2b60e26`.
- **Quando sair a LOA:** nova etapa `sancionada` em `ploa-2027-etapas.json`, com `orgaos` conferido por código, função 19 e
  mínimo da FAPERJ, e `versao` maior.

## Recarga histórica: ensaio no backup real e lotes reversíveis — 22/12/2026

**Provado fora da produção; recarga, conciliação e publicação não executadas.** A trava por GUID, a transação por dia e o
extrator de edição sem `Id:` foram trazidos para cima do `main`. Entraram também o lote por mês com reversão
(`tools/doerj_lote.py`), `--parar-em`, `--reter` e o incidente de edição sem matéria.

- **Linux, Python 3.9, MySQL 8.4:** 795 testes passaram, 8 foram ignorados (7 sem PHP, 1 sem a base da Receita) e 1 falhou:
  `test_narrativa_css.py`, que já falhava no `main` sem este conjunto. As provas PHP com banco ficam para o CI.
- **Backup real:** restaurado em MySQL 5.7.44 isolado. Resultados, limites, plano em lotes e critérios em
  [docs/recarga-retomada-segura.md](docs/recarga-retomada-segura.md).
- **Integração (22/12/2026):** revisado e refeito em ramo limpo. No MySQL 5.7.44 com o `sql_mode` do servidor, as provas
  de recarga, GUID, fluxo integrado e lotes passaram. Em 36 edições reais de 2015 em diante, o extrator novo deu saída
  idêntica à do anterior em 34; as 2 diferentes são extras sem `Id:`, que saíam vazias e agora têm 1 e 5 matérias.
  Os scripts que o cron também usa ainda não foram trocados no servidor.
- **Pendente:** autorização para a recarga, para remover as cópias sem edição e para corrigir a identidade de seis datas;
  prova documental da sétima. O marcador de 2008 a 2014 está em branch própria, porque muda outro período.

## Trava do intervalo e transação única por dia — 21/12/2026

**Integrado e validado localmente, sem publicação.** Quarto worktree:
`worktree t26-recarga-transacional`, branch `integracao/t26-recarga-transacional`,
sobre `c2effbfe30f003c23e0dc19dccbe5a1b3205f67b`. Os três worktrees anteriores e o checkout principal não foram
alterados. Nada foi publicado, enviado ou executado contra produção, SSH, configuração, credenciais ou backups reais.

- **Trava do intervalo inteiro:** `Recarga.tudo()` agora mantém `recarga.lock` na pasta de trabalho durante toda a
  chamada `_tudo()` (estado, dias, derivados, prazos e créditos). `msvcrt.locking` no Windows e `fcntl.flock` no
  POSIX são não bloqueantes; outra recarga histórica recebe `RecargaEmAndamento` antes de ler ou alterar estado/banco,
  e o CLI devolve 75. `com_trava()` continua pegando `cron.lock` somente ao redor de cada dia/etapa; o cron diário
  não foi alterado.
- **Transação do dia:** o caminho histórico chama `carregar_historico()`: uma conexão, leitura/validação de todos os
  JSONLs com `SELECT … FOR UPDATE` nas linhas existentes, gravação de todos os arquivos pelo mesmo cursor e um único
  `commit`. Exceção em qualquer arquivo faz `rollback` total antes de imprimir sucesso. O caminho diário sem a trava
  continua por arquivo; `conferir_lote_historico()` ficou apenas como diagnóstico somente leitura e não é usado pelo
  carregador.
- **Concorrência:** o teste integrado pausa a primeira `Recarga.tudo()` nos derivados depois de o dia já estar
  gravado e com o checkpoint escrito. A segunda, no mesmo trabalho, recebe `RecargaEmAndamento`; não baixa, não
  deriva, não altera snapshot nem checkpoint. A primeira é liberada, conclui e uma terceira chamada não repete o dia.
  A trava também foi exercitada entre dois processos reais e sua liberação após exceção foi testada.
- **Conflito e rollback:** os cenários existentes de ordem trocada, colisão, GUID sintético e ausência continuam
  recusados pelo preflight dentro da transação. Um gatilho MySQL fez o segundo arquivo falhar no `UPDATE atos` depois
  de o primeiro já ter escrito na mesma transação: código 1, mensagem de transação revertida e snapshot anterior
  (edições, atos, corpos, naturezas e ramos) integralmente preservado. Sem o gatilho, a primeira tentativa atualizou
  os dois arquivos e uma segunda repetição manteve exatamente duas linhas em `edicoes`, `atos` e `ato_corpo`.
- **Suíte:** o grupo focado de recarga, GUID, fluxo integrado e cron passou com **60 testes, 1 ignorado**; o arquivo
  integrado tem **7 testes** (os 6 anteriores mais a concorrência); a suíte completa terminou com **744 testes,
  1 ignorado (`fcntl`) no Windows, 0 falhas**. `tests/test_doerj_recarga_guid.py` tem 7 testes, incluindo o
  rollback; `tests/test_doerj_recarga.py` tem a prova de trava mesma-pasta, entre processos e pós-exceção. Archify,
  auditoria e fluxos seguem verdes sem regeneração porque as linhas citadas não mudaram. Os `ResourceWarning` de
  testes alheios já existiam na base.
- **Limites de teste em Linux:** a execução local inteira foi Windows/Python 3.14 com `msvcrt.locking`. O ramo
  `fcntl.flock` não foi executado, o teste existente de `fcntl` do cron foi ignorado e o CI Linux/Python 3.9 não foi
  acionado porque não houve push. O MySQL foi o descartável local; as provas integradas substituem a rede do
  downloader, usam PDFs sintéticos e, na retomada, substituem derivados/finais. O teste de concorrência entre
  `Recarga.tudo()` usa duas threads no mesmo processo, além do teste separado de trava entre dois processos; não é
  uma medição de locks de um dia real nem de deadlocks do MySQL. Os bancos descartáveis foram removidos.
- **Riscos remanescentes:** a trava é por `--trabalho`; worktrees/pastas diferentes contra o mesmo banco não a
  compartilham. O cron diário pode rodar nos intervalos entre etapas, como antes. `FOR UPDATE` e índices únicos
  protegem a transação histórica contra outro escritor que não siga o mesmo protocolo apenas por bloqueio/erro do
  InnoDB, sem retentativa automática; o custo/tempo dos locks de um dia inteiro não foi medido no acervo real.
  Commit do banco e gravação atômica do checkpoint são separados: queda entre ambos reexecuta o dia (idempotente,
  mas sem transação distribuída). Os temporários continuam sem cópia forense e podem sobrar após encerramento
  abrupto. Permanecem os portões de produção de [docs/recarga-retomada-segura.md](docs/recarga-retomada-segura.md).
- **Decisão documentada:** `docs/superpowers/specs/2026-12-21-recarga-trava-transacao-design.md`.

## Integração local das duas entregas da recarga — 21/12/2026

**Integrado e validado localmente, sem publicação.** O terceiro worktree é
`worktree t26-integracao-recarga`, branch `integracao/t26-recarga-guid`, criado
sobre `83fb7cfeb4e771e6c4d4771c0707525646896878`. O cherry-pick de
`00178892562d412d3fa8a7127e575b5649ebea01` produziu `ccc246fab6f027e497ab4931060c3bd24d2faa3b` como filho de
`83fb7cf…`. Os worktrees entregues em `83fb7cf…` e `0017889…` e o checkout principal em `9c3a86b…` não foram
alterados. Nada foi publicado, enviado ou executado contra produção.

- **Conciliação:** `tools/doerj_recarga.py` mantém os diretórios temporários novos por tentativa, a validação da
  ficha/conteúdo baixado, o checkpoint atômico e a retomada de derivados, e passa a chamar obrigatoriamente
  `doerj_carregar.py … --pdf <temporário> --trava-guid-oficial`. O cron diário não mudou. Os testes de retomada foram
  preservados; o teste de encaminhamento foi adaptado para escrever no diretório temporário recebido, exigir a trava e
  confirmar que não sobram arquivos da tentativa. `tests/test_doerj_recarga_guid.py` e `tools/doerj_carregar.py`
  seguem com o preflight integral antes da escrita e o `UPDATE` sem atribuir `guid`.
- **Fluxo completo em MySQL descartável:** o novo `tests/test_doerj_recarga_integrada.py` tem **6 testes**. Só a rede
  do downloader é falsa; `doerj_download.baixar` real grava PDFs/fichas em diretório novo, `doerj_extrair.py`,
  `doerj_temas.py` e `doerj_carregar.py` reais rodam em subprocesso e usam o banco descartável com todas as migrações.
  Os PDFs são sintéticos, acima do tamanho mínimo, com um ato fictício reconhecido pelo extrator. No Windows,
  `com_trava` é chamado diretamente porque não há `fcntl`; na retomada de mês, os derivados do mês e os dois passos
  finais são substituídos, pois não pertencem a este recorte.
- **Recusas preservam estado e banco:** com duas Parte I em ordem trocada, colisão de GUID com outra edição, GUID
  sintético no banco e ficha nova sem GUID, a recarga para antes da escrita. Em cada caso foram conferidos os bytes do
  checkpoint, o snapshot de `edicoes`, `atos`, `ato_corpo`, `ato_natureza` e `ato_ramo`, e os resíduos antigos que
  ficaram nas pastas continuaram iguais. Os diretórios temporários da tentativa foram removidos. Os logs mostraram as
  mensagens seguras do carregador (`GUID e sequência divergem`, `colisão de GUID` ou `sem GUID oficial`).
- **Caminho aceito e retomada:** o reprocessamento coerente atualizou ementas e corpos dos dois atos, preservou os
  GUIDs e os `id_ioerj` (9100001 e 9100002) e não deixou temporários. Na janela 31/01/2024–01/02/2024, uma interrupção
  forçada antes dos derivados de janeiro deixou o checkpoint em 31/01 com um PDF e sem a marca `derivados`. A nova
  execução refez os derivados de janeiro, não baixou novamente 31/01, processou 01/02, gravou `derivados=2024-02`,
  `pdfs=2`, `concluido=true` e, chamada outra vez, não baixou nem derivou nada. As edições ficaram em 31/01=GUID A,
  01/02=GUID B, uma matéria/corpo em cada dia.
- **Suíte e verificadores:** `tests.test_doerj_recarga tests.test_doerj_recarga_guid tests.test_doerj_recarga_integrada
  tests.test_doerj_cron` = **56 testes, 1 ignorado, OK**; `tests.test_doerj_recarga_integrada` = **6 testes, OK**;
  suíte completa = **740 testes, 1 ignorado (`fcntl`), 0 falhas**; `archify_painel.py --verificar`, `auditoria_painel.py
  --verificar` e `conferir_fluxos.py` verdes. A integração não alterou linhas citadas pelo Archify; não foi necessária
  nova regeneração. Os `ResourceWarning` de testes alheios já existiam na base.
- **Riscos remanescentes:** `com_trava` continua sendo uma trava por dia/etapa, não uma exclusão mútua do intervalo
  histórico inteiro; outro processo histórico pode intercalar. O preflight valida em uma conexão de leitura e a carga
  escreve em conexões/transações por arquivo, revalidando antes de cada escrita, sem `SELECT … FOR UPDATE` nem trava
  consultiva; há intervalo entre validação e escrita e falha concorrente posterior pode ocorrer depois de arquivos
  anteriores confirmados. A recusa apaga os temporários (não há cópia forense automática), e encerramento abrupto pode
  deixar temporários. O lock de arquivo não foi exercitado no Windows e o CI Linux/Python 3.9 não foi acionado. Esses
  riscos e os portões de backup/restauração, identidade real, checkpoint original e pós-carga estão consolidados em
  `docs/recarga-retomada-segura.md`.

## Patch candidato da retomada segura da recarga — 21/12/2026

**Aplicado, regenerado e validado localmente, sem publicação.** Como o worktree da trava de GUID já tinha alterações
nos mesmos arquivos, o patch foi aplicado em worktree separado: `worktree t26-patch-f8a1fd1`,
branch `rev/t26-patch-f8a1fd1`, criado de `9c3a86b7a07c5d5358231bd94f1e9c3763e55f27`. O trabalho de GUID em
`t26-bloqueio-guid` foi preservado e não foi mesclado. Nada foi publicado, enviado ou executado contra produção.

- **Integridade do patch:** a seção `From` até o fim foi extraída com bytes UTF-8 e LF, quebra final preservada e
  SHA-256 `926c85df41e4b5c3e55a788a03dc864607bd280dea3229238f1b3160a8882c41`; `git apply --check` passou. Aplicado
  integralmente com `git am` como commit local `2d2f18b72f2c698e0f137723bd2a7a0a5c394886` (pai `9c3a86b…`, autor
  Codex), 5 arquivos, +457/−47: `docs/recarga-retomada-segura.md`, `tests/test_doerj_recarga.py`,
  `tools/doerj_calendario.py`, `tools/doerj_download.py`, `tools/doerj_recarga.py`.
- **Provas do patch:** `python -m unittest tests.test_doerj_recarga tests.test_doerj_cron -v` → 43 testes, 1 ignorado
  (`fcntl`), OK. A suíte completa, antes de regenerar, executou 727 testes e falhou exatamente em
  `Archify.test_em_dia_com_o_codigo` e `Archify.test_linha_de_comando`: a caixa `coletaDiario` ainda apontava para as
  linhas antigas de `doerj_download.baixar` e a página pública estava atrasada.
- **Regeneração oficial:** com Node 24.20.0, Archify 3.3.5 e Chrome 159.0.8154.108, rodei
  `ARCHIFY_CHROME='C:/Program Files/Google/Chrome/Application/chrome.exe' python tools/archify_painel.py` e depois
  `python tools/auditoria_painel.py`. O primeiro regravou as duas páginas e a autenticação sob `docs/fluxos/archify`;
  o segundo sincronizou 34 arquivos e 88 desenhos em `app/dados/auditoria`. As citações de `baixar` passaram de
  245–319 para 274–350 e a revisão gravada é a do commit do patch. Os 8 artefatos gerados foram versionados no commit
  local `d225d0291e32d0ba6d9b0145cab7faa8d27b9b39`. Nenhuma checagem foi desabilitada.
- **Suíte final:** `DOERJ_HOST=127.0.0.1 DOERJ_PORT=3307 DOERJ_USER=root DOERJ_SENHA= PYTHONUTF8=1 python -m unittest
  discover -s tests` → **727 testes, 1 ignorado (`fcntl`) no Windows, 0 falhas**. `archify_painel.py --verificar` →
  archify em dia; `auditoria_painel.py --verificar` → 34 arquivos e 88 desenhos; `conferir_fluxos.py` → 340 regras.
  A suíte emite os mesmos avisos de recursos em testes alheios já observados na base; não houve falha.
- **Limites:** recarga real, push, CI Linux/Python 3.9, deploy e qualquer acesso a produção não foram executados. A
  condição preexistente do console Windows exige `PYTHONUTF8=1` para o teste de subprocesso decodificar UTF-8. Os
  portões abertos de identidade, backup/restauração, checkpoint original, concorrência e pós-carga estão registrados
  em `docs/recarga-retomada-segura.md`; a trava de GUID é entrega local separada e não substitui esses portões.

## Trava de identidade no reprocessamento histórico — 21/12/2026

**Implementado e provado localmente, sem publicação.** Trabalho feito no worktree isolado
`worktree t26-bloqueio-guid`, branch `fix/t26-bloqueio-guid`, criado da revisão pública
`9c3a86b7a07c5d5358231bd94f1e9c3763e55f27` da `feat/t26-beneficio-doacao`; o checkout principal e o cron diário
não foram alterados. Não houve push, deploy, conexão a produção, leitura de configuração de produção nem recarga real.

- **Problema:** a recarga histórica baixa em pasta limpa; o nome do arquivo (e portanto `sequencia` no JSONL) segue a
  ordem da listagem. O carregador procurava a edição por `(data_pub, caderno_slug, sequencia)` e podia atualizar a
  linha de outra Parte I com `COALESCE(guid_novo, guid)`, trocando o GUID oficial existente e associando os atos ao
  `edicao_id` errado.
- **Decisão:** trava opt-in `--trava-guid-oficial` no carregador, passada somente por `Recarga.um_dia()`. A ficha
  lateral precisa ter GUID oficial; o lote inteiro é conferido contra o banco antes da primeira escrita. Para cada
  `(data_pub, caderno_slug)` já cadastrado, GUID e sequência precisam coincidir; colisão, divergência ou GUID ausente
  (inclusive o sintético `sem-guid-…`) termina com código 1, sem escrita e sem avançar `ultimo_dia`. No caminho aceito,
  o `UPDATE edicoes` não inclui `guid`; não há migração. Sem a opção, o caminho diário continua como estava.
- **Patch candidato:** `f8a1fd1` não existe no objeto local (`git cat-file -t f8a1fd1` falhou com código 128). Não foi
  buscado, aplicado nem reimplementado; a entrega cobre apenas o bloqueio independente de identidade.
- **Provas novas:** `tests/test_doerj_recarga_guid.py` usa MySQL local descartável, PDFs/fichas/JSONLs sintéticos e
  GUIDs inventados no formato oficial. Passaram 6 testes de integração: as duas Parte I de 15/01/2024 em ordem trocada
  (snapshot de `edicoes`, `atos` e `ato_corpo` inalterado), colisão de GUID com outra edição antes de escrever o
  primeiro arquivo do lote, ficha sem GUID antes de escrever, legado com GUID sintético preservado sem adoção,
  reprocessamento coerente atualizando corpos sem trocar GUID e inserção de sequência nova com os pares existentes
  coerentes. `test_recarga_entrega_a_trava_de_guid_ao_carregador` prova o encaminhamento pela recarga histórica.
  O `doerj_cron.py` não aparece no diff; o teste existente do pipeline diário continua verde.
- **Suíte e ferramentas:** `python -m unittest discover -s tests` terminou com **721 testes, 1 ignorado no Windows
  (`fcntl`), 0 falhas**. Os testes focados de recarga/cron/novo arquivo passaram com 37 testes e 1 ignorado. A primeira
  execução sem `PYTHONUTF8=1` falhou em um teste preexistente de subprocesso por decodificar saída cp1252 como UTF-8;
  com UTF-8 a execução foi verde e essa condição do Windows não foi mascarada por mudança de teste. `doerj_recarga.py
  --autoteste` e `doerj_carregar.py --autoteste`: OK. `python tools/archify_painel.py --verificar`: archify em dia;
  Node 24.20.0, archify 3.3.5 e Chrome 159.0.8154.108 foram localizados sem desabilitar a checagem. Nenhuma recarga
  real foi executada e a recarga completa continua bloqueada pelos portões já registrados no relatório da revisão.

## Sanções: o filtro "posterior" passa a achar contratos (22/12/2026)

Em `/painel/sancionados`, o filtro e a contagem da lista federal procuravam contrato assinado depois do **fim** da sanção, mas a lista só
tem sanção vigente: o resultado era sempre zero. Agora contam contrato assinado **durante** a sanção, do dia do início em diante, como já
fazem o CADIM na mesma tela e o fator `sancionada_na_assinatura`. Regra SAN-04, tela, capítulo 24 do manual (1.82) e figura
corrigidos; prova em `tests/provar_sancionados.php`, que falhava antes. O endereço `?filtro=posterior` não mudou. Não toca no score.

## Conciliação do Git com a produção — 21 e 22/12/2026

Junta em uma versão só o `main`, a T26, o desempenho e o grafo em coluna, o aquecimento dos prazos, o boletim-3 e o que só existia no
servidor. Sem migração, recarga ou mudança de score. Conteúdo, decisões e reversão em
[docs/conciliacao-2026-12-21.md](docs/conciliacao-2026-12-21.md).

**Publicado em 22/12/2026 às 10h00**, depois do cron do dia: 48 arquivos de código, documentação interna e gerados (PR 3, `35e6588`; o
catálogo com o ajuste do PR 4, `1853267`). Nenhum tinha mudado no servidor desde a comparação. Cópia de segurança com SHA-256 e reversão
específica guardadas em pasta privada.

- **Conferido:** hash dos 48 depois da troca; páginas públicas com as mesmas respostas de antes; `/painel/` sem sessão em 403; nenhum erro
  novo no registro do site; seção do TCE-RJ montada para 400 empresas reais.
- **Prazos:** depois de reaquecer, a seção do PNCP passou de zero para 63 registros com data a conferir.
- **Atenção:** o aquecimento chegou a 442 MB de um limite de 512 MB.
- **Falta:** ler o painel no ar com sessão. Com sessão, só foi visto na prévia local, com dados fictícios.

## Publicação e fechamento do ajuste do extrator do IOERJ — 19/12/2026

**Concluído o deploy seletivo do código; não executada a recarga histórica nem qualquer escrita no banco de produção.** A branch `feat/t26-beneficio-doacao` foi enviada até `58f48a43564261c8e7af6aca4530ec43c3583655`.

- **Pacote versionado:** `3e7f182` corrige `ordenar_por_colunas()` e acrescenta a regressão sintética; `8360124` regenera archify/auditoria; `dd94c79` preserva os comentários remotos e confirma separadamente 27/11/2024; `58f48a4` fecha a rastreabilidade. O CI definitivo `Qualidade` `50524201761` terminou com sucesso.
- **Provas locais:** suíte completa com **714 testes, 1 ignorado e nenhuma falha**; `tests/test_modelo_retroativo.py` com **13 testes**; sete autotestes Python, archify e auditoria verdes (**34 arquivos e 88 desenhos**). A regressão do ordenamento falhava antes da correção.
- **Recargas reais descartáveis:** 11–12/02/2016 produziu 229 matérias/corpos e registrou a Parte IB inválida como incidente sem bloquear 12/02; 15/01/2024 preservou 240 IDs e duas Partes I; 23/05/2024 preservou 241 IDs e separou SETD 42 (`2567912`), SEIOP 651 (`2568101`) e EMOP 1.220 (`2567946`); 27/11/2024 preservou 236 IDs e separou GSI/DGAF 18 (`2610099`), SEIOP 806 (`2610170`) e Transformação Digital (`2610228`). Downloads e MySQL foram isolados e o banco descartável foi removido. Detalhes e arquivos de resultado estão em `working files/recarga-validacao-20261219/`.
- **Deploy:** somente `tools/doerj_extrair.py` foi substituído. O SHA-256 local e remoto ficou `fefdfdc03d9732ac13eff9b840f655053e3d3c2fe072d89af5f64b62472db762`; o autoteste no servidor respondeu `autoteste: tudo certo`.
- **Backup e rollback:** o arquivo anterior e o estado foram preservados em cópia de segurança privada. O estado histórico manteve o SHA-256 `08e96312a2a27911f392899e3df86d73bb994ab52bf50661d98ac75b5898e463` antes e depois. Rollback de código consiste em restaurar somente o extrator desse backup, sem apagar dados nem incidentes.
- **Saúde da produção:** `doerj.rio/` e `lupalegal.rio/` responderam HTTP 200; `/painel/` redirecionou para `https://lupalegal.rio/painel/` e terminou em 403 sem sessão. O cron diário não mudou.
- **Pendências:** a revisão externa independente deste diff não ocorreu. `claude`, `codex`, `deepseek` e `gh` não estavam disponíveis nesta sessão, e o consolidado recebido é anterior à correção e não a revisou. A recarga histórica completa, a avaliação final dos incidentes e a nova medição dos sinais continuam pendentes e exigem autorização operacional específica e plano de backup/rollback de dados.

## Fechamento do archify e versionamento local — 19/12/2026

**Concluído, sem push, deploy ou alteração da produção.** A reconciliação foi versionada no commit `4da49cf` (103 arquivos); a pasta `artigos/` ficou fora desse commit.

- **Compatibilidade do gerador:** no Windows, o Node disponível era `node.CMD`, encontrado pelo terminal mas não pelo `CreateProcess` quando chamado só como `node`. `tools/archify_painel.py` passou a resolver o executável com `shutil.which`, com erro explícito se estiver ausente; `tests/test_archify.py` ganhou a prova de regressão para launcher `.CMD` e ausência do Node.
- **Regeneração:** `python tools/archify_painel.py`, com `ARCHIFY_CHROME` apontando para o Chrome instalado, gerou as duas páginas e `docs/fluxos/archify/autenticacao.json`. `python tools/auditoria_painel.py` sincronizou as cópias públicas: 34 documentos e 88 desenhos.
- **Provas finais:** `python tools/archify_painel.py --verificar` respondeu “archify em dia com o código”; `python -m unittest tests.test_archify` passou com **7 testes**. A suíte completa terminou com **706 testes, 1 ignorado no Windows (`fcntl`) e nenhuma falha**. A primeira repetição havia acusado somente as cópias públicas da auditoria desatualizadas, corrigidas pelo gerador antes da rodada final. Log: `working files/reconciliacao-local/unittest-completo-archify-verde.log`.

## Reconciliação local do checkout com a produção — 19/12/2026

**Concluída somente no checkout, sem deploy, commit, push, acesso de escrita ou alteração na produção.** A divergência registrada na transição de 18/12 foi tratada sem regredir o servidor nem reescrever seu histórico.

- **Paridade principal:** checkout e produção passam a ter **21 destinos e manual 1.79**. `app/dados/manual-painel.html` foi regenerado e comparado byte a byte com a cópia do HTML publicado: são idênticos. A exceção pública local de `/painel/` foi preservada, sem copiar o roteador remoto inteiro.
- **Código e dados reconciliados:** Contratos e Licitações da ALERJ, CADIM/RF-CAD-7, boletim-2, cache/exportação e respectivos coletores, migrações, telas e testes foram incorporados ao checkout. O cron inclui `doerj_alerj_contratos.py` e `doerj_alerj_licitacoes.py`; `doerj_siga_lances.py` e `doerj_responsabilizacao.py` continuam fora dele, como na produção, e o teste protege essa decisão.
- **RF-CAD-7:** inidoneidade e proibição vigentes entram em `sancao_vigente`; os demais registros entram em `sancao_anterior`; CADIM também alimenta `sancionada_na_assinatura`, `sucede_sancionada`, `sancoesDe` e o selo. Suspensão da ALERJ não impede contrato com o Executivo.
- **Documentação viva:** catálogo com **340 regras conferidas com o código**, auditoria regenerada com **34 documentos e 88 desenhos**, menu com **21 destinos e nenhuma falha**. Quatro âncoras documentais (ACE-15, SAN-04, PAS-08 e BEN-06) foram alinhadas ao comportamento existente, sem mudar regra de negócio.
- **Correção encontrada pelas provas:** a ficha da empresa voltava sempre para `/painel/empresas`, perdendo filtro, página e âncora. O link passou a usar `pn_volta_fila`, como a ficha do contrato. A prova HTTP que detectou o problema passou depois da correção.
- **Provas PHP concluídas:** `provar_contratacoes.php`, **618 verificações**; `provar_painel_http.php`, **360 verificações**, ambas sem falha. Também passaram as provas de contratos e licitações da ALERJ, sancionados e boletim, o lint dos PHP reconciliados e a prova da auditoria.
- **Provas Python concluídas:** suíte completa com **705 testes: 702 aprovados, 1 ignorado no Windows (`fcntl`) e 2 falhas, ambas exclusivamente no archify bloqueado**. Seleção direcionada com 75 testes, 1 ignorado e nenhuma falha; 16 testes de fluxos, auditoria e manual; 5 testes específicos do manual. A asserção de sancionados foi atualizada para a estrutura `if`/`else` atual, mantendo a proteção de que sanção de outro ente não recebe comparação de data.
- **Qualidade complementar:** `test_modelo_retroativo.py` passou com **13 testes**; seis autotestes Python e as verificações de LGPD e vocabulário passaram; **45 pares de contraste** atendem à WCAG 2.1 AA e **38 verificações de leis** passaram. Menu, fluxos, PLOA, auditoria PHP, textos PHP e lint também foram aprovados.
- **Lote final de contratações e integrações:** terminou com código 0 e sem falhas no log. Cobriu lint amplo, cargas SIGA/contratações, boletim, emendas, sancionados, CNPJ, prazos, HTTP público/interno, PNCP, preço, tomadas, leitura, eventos, acordos, TAC, família, entidade/cargo, pessoal público e recarga. As provas de carga de entidade/cargo e de janela de recarga executaram 2 testes cada, ambas com resultado `OK`.
- **Banco, instalador e auxiliares:** o esquema real local aplicou **79 migrações** e passou nas consultas de validação. `backend/db/instalar.sql` foi regenerado com as 79 migrações e uma segunda geração reproduziu o mesmo arquivo. Pessoal, caminhos, créditos, exportações, downloads HTTP e telas de créditos passaram.
- **Ressalva editorial preservada:** o glossário do Apêndice C da versão 1.79 diz “nove trilhas”, enquanto o capítulo 31 lista dez, incluindo T26. “Nove” foi mantido para não criar uma versão 1.80 nem quebrar a paridade byte a byte; corrigir para “dez” na próxima versão de conteúdo do manual.
- **Archify, estado durante a reconciliação:** os dois `.archify.json` foram mesclados, mas HTML e `autenticacao.json` ainda estavam antigos porque o gerador exigia código commitado. O bloqueio foi resolvido no fechamento registrado acima, sem contornar a trava.
- **Evidência histórica, não nova conferência de produção:** a medição já registrada do RF-CAD-7 comparou caches de **3.043 empresas e 13.886 contratos**, com pontos, fatores e textos idênticos; nenhum score mudou. Quatro raízes já tinham fator por outra fonte e seis contratos de 2013–2014 durante suspensão ficaram fora pela decisão. Isso não substitui a leitura autenticada de uma ficha CADIM nem uma nova conferência do topo da fila.
- **Produção:** inalterada nesta etapa. Não houve publicação dos artefatos locais nem alteração de banco de produção.

## Transição do LupaLegal: storytelling e navegação por tarefas — 18/12/2026

**Publicada em produção em 18/12/2026, sem commit nem push.** Guia autocontido para a mudança conceitual e sistêmica em [docs/transicao-lupalegal.md](docs/transicao-lupalegal.md).

- **Narrativa:** “Do documento à verificação”. O produto apresenta a vida pública da contratação e o percurso demanda → documentos → relações → fonte → decisão, sem apagar a linguagem técnica dos módulos analíticos.
- **Entrada e Visão geral:** busca e tarefas vêm primeiro; score, rankings, fatores frequentes e mapa saem da abertura. Permanecem números factuais, datas das fontes, resumo de revisões e perguntas que levam a consultas existentes.
- **Menu em produção:** Pesquisar, Acompanhar, Explorar e Entender reúnem **21 destinos**, nas mesmas URLs e com os mesmos estados ativos. A reconciliação preservou Contratos da ALERJ e Licitações da ALERJ, que já existiam em produção mas não neste checkout. O checkout local continua com 19 destinos: divergência a reconciliar, sem sobrescrever produção.
- **Preservação:** nenhuma tabela, rota, funcionalidade, coleta, cache, grafo, IA, relatório, fator, peso, limiar, fonte ou regra de casamento foi alterado ou removido. O manual de produção preservou CADIM/RF-CAD-7, boletim-2, capítulos 34/35 e as melhorias remotas, e restaurou integralmente a T26 e as dez trilhas do capítulo 31.
- **CGE-RJ:** o artigo e o comparativo local foram lidos como evidência de fluxos institucionais e de diferenças de arquitetura. Não se reabrem as decisões de não usar IA em lote no SEI, não adotar Neo4j, não enviar e-mail e não criar peso por setor. Análise documental e rastreio de desfecho ficam para requisitos futuros.
- **Arquivos publicados:** somente oito artefatos reconciliados: views `entrada.php`, `geral.php` e `_layout.php`; `painel.css` e `lupa.css`; `cap00-painel.svg` e `cap02-menu.svg`; `app/dados/manual-painel.html`. Manual **1.79 em produção**; o HTML local permanece em **1.78**. Não foram enviados testes, scripts, documentação, pacote npm ou a árvore inteira. Não houve migração.
- **Interface:** busca com rótulo visível e uma ação principal; quatro atalhos explicam a tarefa; o percurso deixa de ser cartão aninhado; o bloco final redundante sai da Visão geral; a prévia pública abre os quatro grupos com `details`/`summary`. Em produção, os 21 destinos permanecem no HTML.
- **Referências de UI/UX:** Impeccable (Apache 2.0) e UI UX Pro Max (MIT) foram comparados e registrados no guia. Adotados hierarquia, redução de carga, progressive enhancement e auditoria; rejeitados sidebar, nova paleta, outra fonte e animações genéricas. `PRODUCT.md` e `DESIGN.md` passam a usar “Mesa de verificação documental”.
- **Baseline local anterior ao deploy:** `provar_contratacoes.php` passou; `provar_painel_http.php` passou com 353 verificações. A suíte Python completa passou com 667 testes e 7 ignorados. Manual local 1.78 e HTML em dia, 15 testes direcionados, 306 regras de fluxos, 32 arquivos e 86 desenhos da auditoria, archify, lint PHP e contraste também passaram. Essa baseline não substitui as provas do pacote reconciliado.
- **Prévia local:** `package.json` e `scripts/preview.*` servem apenas a fixture fictícia. No navegador foram conferidos os quatro grupos, os 19 destinos do checkout, o menu móvel, o tema claro, a impressão e a ausência de rolagem horizontal em 375, 768, 1024 e 1440 pixels. O servidor temporário foi encerrado.
- **Impeccable:** o canal estável `latest` do npm é 4.13.16, usado no detector; 4.13.19 está em `beta` e não foi usado. Nenhum aviso novo: 110 ocorrências na base e 109 depois, com duas novas recomendações de tamanho de fonte e nenhum aviso novo.
- **Backup e reversão:** cópia de segurança privada, com os oito arquivos anteriores; SHA-256 `16dc8fb4c7ac94d54de3c4699b85bb71e2821830df84bab7071a9f0d8c033040`. A configuração anterior dos dossiês está em cópia de segurança privada, fora do repositório e sem exposição de credenciais.
- **Provas do pacote e de produção:** três PHP sem erro de sintaxe, dois SVG com XML válido, zero marcadores de conflito, 21 destinos/4 grupos e hashes remotos iguais aos reconciliados. Home e recursos 200; portal público 200; rotas restritas 403 sem sessão. Com acesso temporário, Visão geral, manual 1.79, Benefícios e as duas rotas da ALERJ responderam 200; os três cartões e o resumo de revisões estavam presentes; os sete dossiês foram listados. O acesso foi revogado e a rota voltou a 403. A abertura pública foi conferida por captura renderizada.
- **Correção operacional necessária:** os sete dossiês existiam em pasta privada, mas a web não os listava porque `dossies_dir` não estava configurado e `HOME` não é confiável no processo web. `config/config.php` de produção passou a apontar explicitamente para esse diretório, sem mudar código, dados ou segredos. Depois disso, a lista autenticada apresentou os sete.
- **Falta:** prova física de teclado, inspeção visual autenticada e avaliação com usuários. A administração de módulos está especificada, mas não implementada. A reconciliação local das rotas da ALERJ, do manual 1.79 e das demais diferenças reais foi feita em 19/12/2026, sem alterar produção; a regeneração do archify foi concluída no fechamento posterior, registrado no início deste arquivo.
- **Repasse às sessões (18/12/2026):** `AGENTS.md` e `CLAUDE.md` passam a abrir pela mudança de abordagem e pela leitura obrigatória de `docs/transicao-lupalegal.md` e `docs/roadmap-observatorio.md`; a memória do projeto no Claude Code recebeu a mesma nota. É mudança de instrução, sem alteração de produto nem de código.

## Proposta T26: benefício fiscal a empresa que doou a eleito — 18/12/2026

**Publicado em produção em 18/12/2026, 20h26** (commit 4d5aedc, branch `feat/t26-beneficio-doacao`). Treze arquivos, com merge de
três vias sobre a cópia de produção (Empresas.php, BeneficiosFiscais.php, manual e auditoria divergem do repositório) e backup em
cópia de segurança privada. Hashes em produção iguais aos locais e `php -l` limpo. O manual em produção recebeu só
os trechos da T26 e passou a 1.68. Os números de linha em conflito no catálogo da auditoria ficaram com os do repositório, e
os hashes de `autenticacao.json` foram recalculados para os arquivos alterados. **Conferido no ar, pelo PHP do servidor:** o
recorte devolve o esperado nas duas abas; a busca por CNPJ com pontuação segue
funcionando; `/painel/beneficios`, `/painel/caminhos` e `/painel/manual` respondem 403 sem sessão; a home responde 200.
**Falta:** abrir a ficha e o recorte logado no navegador.

**Só documentação e medição, nada publicado.** Lacuna: benefício (SEFAZ, CPPDE), sócios (Receita) e doações (TSE) já estão
nas bases, mas nenhuma regra os junta quando a empresa não tem contrato, porque os indícios de doação só valem para contratadas. Tipologia T26 no catálogo (`situacao: lacuna`, sem fator);
desenho fixado antes de rodar e resultado em `docs/fluxos/18-medicoes.md`; números só no registro privado.
**Conferido na fonte (18/12/2026):** TSE, CPPDE, SEFAZ e quadro societário; tudo bate. **Pendente:** decisão do usuário sobre cartão na ficha e filtro em
`/painel/beneficios`.
`docs/indicios/validar.py` aceita a T26; continua acusando a T25, incompleta desde antes (sem `situacao` e `referencias`).

**Implementada localmente em 18/12/2026, não publicada, fora do score** (decisão do usuário: cartão e filtro; o aviso de sobrenome A1 ficou
de fora). `Empresas::mandatoEleito` (governador e vice pelo `mandatoGovernador`, deputado 1º/fev a 31/jan do 5º ano, senador até o 9º);
`CaminhosBeneficios::referenciaBeneficio`, `avaliarDoacao` e `porqueDoacao` (puras) e o cartão `BEN-DOA-01` (trilha restrita) na ficha, antes de
`BEN-FON-01`; `CaminhosBeneficios::raizesComDoacao` alimenta o filtro `doacao=1` de `/painel/beneficios` (`BeneficiosFiscais::recorteDoacao`),
com a caixa de seleção rotulada, o filtro preservado nas abas e na paginação e o aviso de que o recorte não é conduta. Regras `BEN-11` e `BEN-12`
em `docs/fluxos/regras.json`; RF-CAM-9 e RF-CAM-10; manual 1.75. Provas: `tests/provar_caminhos.php` (casos fictícios de gatilho, não gatilho,
C1, mesmo doador, texto sem nome e vocabulário proibido) e `tests/provar_painel_http.php` (ficha e filtro nas duas abas, 403 sem sessão).

## Busca de benefícios fiscais aceita CNPJ com pontuação — 18/12/2026

**Publicado em produção em 18/12/2026.** Em `/painel/beneficios`, colar o CNPJ no formato usual (pontos, barra
e hífen) devolvia zero nas duas abas: o termo ia literal para o `LIKE` da coluna `cnpj`, que guarda o número sem
pontuação. `BeneficiosFiscais::condicoes()` passou a normalizar só o valor comparado com essa coluna, mantendo letras e
números (para não quebrar CNPJ alfanumérico); os outros campos (nome, processo, norma, resultado etc.) continuam com o
termo original. Nenhum fator, peso, limiar, fonte ou regra de casamento mudou.

**Provas.** `tests/provar_painel_http.php` ganhou a checagem "benefícios: a busca por CNPJ com pontuação encontra a
empresa nas duas bases", que falhou antes da correção e passou depois; a suíte HTTP do painel passou inteira (348
checagens, exit 0) e os 14 testes de `tests.test_beneficios_fiscais` + `tests.test_doerj_beneficios` passaram. Manual
1.74 e fluxo 19 atualizados; HTML do manual regenerado. Suíte Python inteira: 667 testes, 3 ignorados, OK.

**Produção.** Arquivos enviados por SFTP após conferir os SHA-256; backup prévio em
cópia de segurança privada (4 arquivos). Foram ao ar `app/BeneficiosFiscais.php`, a página de
auditoria do fluxo 19 e seu hash em `autenticacao.json`. A página do manual em produção estava na 1.66; como o HTML local
(1.74) inclui outras mudanças ainda não publicadas, recebeu só os trechos desta correção e passou a 1.67.

**Conferido no ar.** `php -l`; hashes iguais aos locais; a consulta de `BeneficiosFiscais::listar` com e sem pontuação
deu os mesmos totais nas duas bases (SEFAZ 2, CPPDE 1). Com acesso temporário, revogado em seguida, as duas abas de
`/painel/beneficios` com o CNPJ formatado responderam 200 com os registros; `/painel/manual` mostrou a versão 1.67 e a
frase nova.

## Busca por número de processo em qualquer grafia — 21/12/2026

**Problema.** Um ato publicado e presente no acervo não era achado pelo número do processo na grafia usual, e o resultado
vazio pode ser lido como "não existe".

**Causa confirmada.** `juntar_hifen()`, em `tools/doerj_extrair.py`, desfaz a quebra de palavra no fim da linha. Em
"SEI-" seguido de quebra ela apaga um hífen que é do número: o texto fica "SEINNNNNN/NNNNNN/AAAA". O índice de texto vê
"SEINNNNNN" como uma palavra só, e nem a frase do `MATCH` nem o `LIKE` casavam as outras grafias.

**Feito.** `Acervo::processo()` reconhece um número de processo inteiro e `Acervo::buscar()` procura todas as grafias; vale
para `/busca` e `/api/v1/atos`. Sem migração e sem recarga. Número de lei ("NN.NNN/AAAA") e número pela metade continuam na
busca literal.

**Prova.** `tests/provar_busca_processo.php` (no CI): falhava antes, passa agora, com casos negativos (outro órgão, sequência,
ano, algarismo a mais, lei). Acervo sintético de 200 mil atos, MySQL 8.4 local: 23 a 25 ms por processo SEI (47 ms na primeira
consulta), contra 64 a 122 ms na grafia com hífen antes; formato antigo com 333 atos, cerca de 60 ms, contra 46 ms. `EXPLAIN`:
entra por `ft_texto` e lê `atos` pela chave primária.

**Publicado em 21/12/2026.** `app/Acervo.php` em produção é idêntico ao do commit `ba8437f`. Conferido na API pública: o ato do
defeito aparece com hífen, sem hífen, com espaços e só com os números, em cerca de 0,5 s; também na página `/busca`, com hífen.
Processo inexistente dá zero. No MySQL 5.7 a consulta entra por `ft_texto`. O formato antigo leva cerca de 1,1 s, mas chegou a 4 e
9 s em primeiras consultas.

**Falta.** Decidir a correção na extração, não aplicada: manter o hífen quando a linha seguinte começa por algarismo. O mesmo
defeito atinge o CNPJ quebrado antes dos dígitos finais e deixa sem `processo` o ato antigo que ficou "ENN/...".

## Boletim SIGA de 21/12/2026 conferido: não foi gerado, porque o cron parou antes — 21/12/2026, 19h

Conferência só de leitura em produção; nada foi publicado nem gravado.

- **O boletim do dia não existe.** O cron das 9h15 terminou em falha às 10h02: `tools/aquecer_interno.php` estourou os
  512 MB de memória ao gravar um cache (`Interno.php:107`), logo depois de "mapa do painel ok". O pico já era de 394 MB no
  passo do risco por contrato. O último sucesso foi 18/12, 10h11.
- **O que ficou sem rodar:** tudo depois desse passo, isto é, `aquecer_alertas.php`, a leitura de casos (com o relatório
  semanal de segunda-feira), a IA redatora e o boletim. As cargas do dia (atos, SIGA, CGU, ALERJ, TCE, PNCP) terminaram antes.
- **A extração avançou:** `CONTRATOS` de 21/12, 128.442 contratos com CNPJ válido, zip com Last-Modified de 21/12, 06h29 GMT.
  Foram marcados 86 códigos com `primeira_carga` de 21/12; 1 código deixou de vir e nenhum reapareceu.
- **O que o boletim traria** (`Boletim::gerar` numa transação desfeita): 86 novos, R$ 77,5 milhões, todos contratados entre
  15 e 19/12; 0 entrada tardia; 0 concentração (o maior contrato é 31,5% do dia); 0 preço; 1 repetição para revisão.
- **A repetição se apoia num contrato cancelado.** São 3 contratos da mesma empresa, unidade e data, conferidos com o CSV, mas um
  está Cancelado e sem processo. Restam 2, abaixo do mínimo de 3. As regras do boletim não olham o status do contrato.
- **Correção do registro de 18/12:** os cerca de 3.500 contratos "antigos" do CSV não são entrada tardia. O CSV de 21/12 tem
  3.545 códigos fora da base: 2.187 com CPF mascarado e 1.358 com número que não passa como CNPJ. O carregador os descarta por
  regra, e eles não vão entrar. O manual (cap. 32) ainda os cita como exemplo de entrada tardia.
- **`error_log`:** além do estouro, 18 "Too many connections" entre 17h e 19h de 21/12, no horário gravado pelo log.

Pendências a decidir: (1) memória do aquecimento, sem o que o cron pode falhar de novo; (2) rodar os passos perdidos de 21/12;
(3) deixar contratos cancelados fora das regras do boletim; (4) corrigir o exemplo no manual.

**Corrigido e retomado no mesmo dia, 19h49.** Causa do estouro: desde 18/12 os riscos por contrato (~130 MB) ficam na memória do
processo (memo de `Empresas`), e o cálculo dos prazos, que vinha depois, usa ~280 MB. `tools/aquecer_interno.php` agora aquece os
prazos **antes** dos riscos; o limite de 512 MB não mudou. Testado em produção em arquivo separado: terminou com pico de 442 MB, 16 s de CPU
e as mesmas contagens da manhã (3.044 empresas e 13.893 contratos com fator). Cópia anterior em
cópia de segurança privada. O código está no commit local `39c9b79` (branch
`fix/aquecer-memoria`, sobre o `main` local, que tem o trabalho de desempenho ainda não enviado); aqui ainda não está.

Os passos perdidos rodaram na ordem do cron: alertas, leitura diária, IA redatora (30 casos, 60 chamadas), semanal 2026-W51 e
boletim. `preco-unidade` foi encerrado uma vez pelo servidor (SIGKILL, causa não identificada) e terminou ao ser repetido (50 s de CPU,
204 MB). Boletim de 21/12 gravado: 86 novos, 0 entrada tardia, 1 repetição (a do contrato cancelado, acima).

Das pendências, (1) e (2) estão feitas. (3) e (4) foram resolvidas no mesmo dia pelo boletim-3 (`5df4fd4`, manual 1.80),
publicado às 20h14: contrato cancelado ou rejeitado sai da conta e das regras, e o exemplo do manual foi corrigido. Observar: a folga de memória é de só 70 MB, e um SIGKILL num
alerta derruba o resto do cron, inclusive o boletim.

## Boletim SIGA de 18/12/2026 conferido: zero por arquivo parado, não por falta de contrato — 18/12/2026, 14h

**Conferido, com dois problemas a corrigir antes de dar o RF-CGE-5 por pronto.** O cron rodou sem erro e o boletim de
18/12 foi gravado às 10h11 com 0 contrato novo, 0 reaparição e 0 sinal. O zero não é real:

- **O `CONTRATOS.zip` do SIGA não foi atualizado em 18/12** (Last-Modified 17/12, 06h30 GMT), e é ele que `doerj_siga.py`
  baixa. O `CONTRATOS.CSV` avulso, no mesmo endereço, foi atualizado em 18/12 às 07h10 GMT, com extração de 18/12. A carga
  das 9h21 regravou os mesmos 128.357 contratos (extração 17/12), e o boletim disse "nenhum contrato novo" sobre um arquivo
  que não mudou. O boletim precisa distinguir "sem extração nova" de "sem contrato novo".
- **O CSV de 18/12 tem 3.598 códigos que o banco não tem**, mas só 52 acima do maior código já visto e só 125 com data de
  contratação em 2026 (58 em dezembro). Os outros 3.473 são contratos de 2012 a 2018, quase metade cancelados. Quando
  entrarem, o boletim como está os listaria como "novos". "Novo" precisa olhar também a data de contratação, e o que é
  antigo e aparece agora vai para uma lista à parte.
- `siga_contrato_visto` segue com os 128.357 da semeadura (`primeira_carga` nula).

**Corrigido e publicado no mesmo dia, 14h45 (`boletim-2`).** Carga com extração igual ou mais velha que a anterior não
marca ninguém em `siga_contrato_visto`, e o boletim do dia diz "o SIGA não publicou extração nova (última: dd/mm)".
"Novo" passou a exigir data de contratação a até 30 dias do boletim (`Boletim::DIAS_NOVO`); o resto é "entrada tardia",
listado à parte e fora das regras. Na revisão, o dia padrão do `boletim_siga.php` passou a ser o da última carga
(`siga_extracao.carregado_em`): com a maior `ultima_carga`, o dia de zip parado não teria boletim. Em produção: backup
`~/doerj-antes-boletim2-20261218-1445.tgz`; a marcação de `ultima_carga` feita hoje sobre o zip parado foi desfeita
(128.357 linhas voltaram a 17/12, nenhuma era novo nem reaparição) e o boletim de 18/12 foi regerado como "sem extração
nova". Falta: ver a tela logado e conferir o primeiro boletim com extração nova, que deve trazer a entrada tardia.

## Mapa: etiquetas de fora do RJ viram link — 18/12/2026, 09:10

**Publicado** (66cadda). As etiquetas "Sede em UF" e "Sede sem município identificado" das camadas de sedes, fracionamento
e redes abrem `?uf=XX` (ou `?uf=sem`) com a lista das empresas e o link para o cartão; antes eram só texto. Cache `mapa-3`.

- **Ressalva conferida antes:** a importação da Receita (`receita_vinculos.py`, `receita_socios.py`) lê os arquivos nacionais
  sem filtro de UF, e nenhum fator da nota penaliza sede fora do RJ. As de fora não estão subavaliadas por falta de dado nosso;
  CADIM e benefício da SEFAZ-RJ só cobrem o RJ por natureza da fonte.
- **Produção:** patch só do diff (Mapa.php e painel.css de produção estão em CRLF, e o painel.css diverge do repositório);
  CSS também em `~/lupalegal.rio`. Backup `~/doerj-antes-mapa-uf-20261218-0909.tgz`.
- **Conferido no servidor:** sedes 15 etiquetas-link, fracionamento 6, redes 14; `uf=SP` lista 86 empresas com 86 links;
  UF inválida não escolhe nada; rota 403 sem sessão; home 200. **Falta:** abrir logado no navegador (Chrome sem extensão
  conectada no momento).

## Publicação do RF-CGE-4 e do RF-CGE-5 em produção — 17/12/2026, 17:30

**Publicado.** Merge de três vias por arquivo (base 2c85be0, produção, main 6097282), porque a produção não bate com
nenhum commit: preservados o CNPJ alfanumérico, a chave do contrato qualificada pela raiz (A9, `chave-contrato-1`), a
leitura por evento e as diferenças do cron. Manual e auditoria foram enviados inteiros do main (produção estava no manual 1.52).

- **"Conferido" de produção substituído** (decisão do usuário, 17/12): a produção tinha, desde 15/12 e fora do repositório,
  a decisão `conferido` (`marcarConferido`, `revogarConferido`, ações `conferido`/`revogar_conferido`). Foi trocada por
  confirmado/inconclusivo do RF-CGE-4. `risco_revisao` estava vazia (0 linhas): nenhum registro perdido.
- **Backup:** `~/doerj-antes-cge45-20261217-1730.tgz` (25 arquivos) e `~/backup-risco-revisao-antes-072.sql`.
- **Migrações 072 e 073 aplicadas**; colunas `regra_versao` e `amostra` e tabelas `siga_contrato_visto` e `siga_boletim` conferidas.
- **Semeadura do boletim:** 128.357 contratos marcados como anteriores ao boletim (`primeira_carga` nula), com a carga de
  17/12. O boletim de 17/12 foi gravado como "nenhum contrato novo". O primeiro boletim com contratos é o da carga de 18/12
  (cron das 9h15, passo `boletim_siga.php` no fim de `doerj_cron.py`).
- **Conferido no ar:** `php -l` e `py_compile` no servidor; lupalegal.rio e doerj.rio 200; `/painel/boletim` 403 sem sessão;
  `/interno/?p=precisao` 401 sem login; score servido do cache sem mudança (3.041 empresas, topo 87/72/70); sorteio com a
  mesma semente repete a lista (população de 721 no fator `valor_medio`); precisão sem linhas, como esperado.
- **Falta:** abrir `/interno/?p=precisao` e `/painel/boletim` logado; conferir o boletim de 18/12 e os seguintes antes de dar
  os limites do boletim por calibrados.

## Boletim diário do SIGA (RF-CGE-5) — 17/12/2026

**Implementado, a conferir em produção.** Pesquisa e desenho: seção 5.3 do artigo e [docs/fontes-cge-rj.md](docs/fontes-cge-rj.md), §1 ("Evitar fadiga"); decisão do usuário de 16/12 (só regras fixas, sem IA, sem e-mail). Nenhum projeto externo foi copiado: o boletim reaproveita o critério do alerta "acima da mediana do Estado" que já existia.

- Migração **073** (`backend/db/073-siga-boletim.sql`, espelhada em `instalar.sql`): `siga_contrato_visto` (primeira carga, última carga, reaparição) e `siga_boletim` (um por dia). "Novo" é primeira aparição na carga, não data de contratação, porque `siga_contrato` é regravada inteira.
- Carga (`tools/doerj_siga.py`, `registrar_visto`, mesma transação): a primeira execução semeia (nada vira "novo"); depois novo, recarga e reaparição; idempotente no mesmo dia.
- `app/Boletim.php`: `avaliar` pura (concentração do dia, repetição no mesmo dia com cautela de processo único, preço acima da mediana pelo critério único `Empresas::SIGA_ACIMA_MEDIANA`), `gerar` grava com REPLACE só depois de calcular. `tools/boletim_siga.php` roda por último no `tools/doerj_cron.py`.
- Tela `/painel/boletim` (menu Cruzamentos, "Boletim SIGA"), manual 1.62 (cap. 32), fluxograma 22 com BOL-01..06.
- Provas: `tests/provar_boletim.php`, `tests/provar_siga_boletim.py`, rotas em `tests/provar_painel_http.php`, menu em `tests/provar_menu_painel.php`, cron em `tests/test_doerj_cron.py`.
- **Falta:** rodar a carga e o gerador em produção e conferir os primeiros boletins (o primeiro dia só semeia; "novos" aparecem a partir da segunda carga) antes de dar por pronto; os limites (5 contratos, 50%, R$ 1 milhão, 3 contratos) vêm do desenho e não foram calibrados. Se o cron só existir no servidor, a linha é `php tools/boletim_siga.php`, depois da carga do SIGA e dos itens.

## Desenvolvimentos posteriores da CGE-RJ — 17/12/2026 · somente especificação

Leitura da seção 5.3 de Moraes e Cavalcante (Revista da CGU 18(34)), decidida pelo usuário em 17/12. Sem código nesta
entrega.

1. **Alta, complexidade média, implementado em 17/12/2026 e aguardando publicação (migração 072).** RF-CGE-4: revisão com três estados (confirmado, rejeitado, inconclusivo) e
   versão da regra, migração nova sem alterar as linhas de `risco_revisao`; amostra com semente fixa; precisão por
   fator no painel. Pré-requisito do item 4 de "Fontes da CGE-RJ" (pesos).
2. **Média, complexidade média, implementado em 17/12 (ver "Boletim diário do SIGA", acima).** RF-CGE-5: boletim diário
   dos contratos SIGA novos no painel, três regras fixas, unidade de fornecimento conferida antes do preço, sem e-mail.
3. **Fora do código.** Ler o original da IN AGE nº 57/2026 antes de citá-la; levar à troca com os autores a leitura por
   órgão (RF-ORG) como formato possível para as UCI em 2027 e o RF-MET-6 (alertas que viraram apuração).

## Auditoria do score publicado — 16/12/2026

**Alta, diagnóstico em andamento.** Comparar as filas publicadas de empresas e contratos com a lógica de produção.
Medir presença, efeito marginal, sobreposição, concentração e dependência temporal dos fatores, sem alterar pesos,
regras, dados ou caches. Só registrar agregados. Exigir reprodução da linha de base antes de interpretar os cenários.

## Fontes da CGE-RJ — 16/12/2026 · somente especificação

**Concluído nesta etapa.** [Revisão do artigo, conferência das fontes e contrato do programador](docs/fontes-cge-rj.md).
Decisões do usuário registradas. Sem migração, coletor, carga, alteração de painel ou peso nesta entrega.

1. **Alta, complexidade alta, pendente.** Caracterizar o score atual e medir em separado a retirada de pontos
   por nome. Integração do Executivo bloqueada por HTTP 503. Validar CPF, lotação, competência, chave e paginação.
2. **Alta, complexidade média, pendente.** Ampliar candidaturas sem duplicar o indício D. Avaliar RF-004 e RF-005
   separadamente. Marcar 2024 sem chave. Conferir depois a extração mensal da PGE-RJ por raiz.
3. **Média, complexidade alta, pendente.** PGFN, leniência, PEP, CEPIM só como contexto de entidades sem fins
   lucrativos e TCU PJ. Uma fonte por entrega com autoteste, integração MySQL, HTTP, regressões, manual e pipeline.
4. **Decisão pendente.** Medir cobertura e ambiguidades, conferir topo em produção e amostra independente da ordem
   da fila. Registrar falsos positivos e respectivas provas. Pesos em aberto até revisão dos resultados pelo usuário.

## Caminhos de verificação de benefícios fiscais — 15/12/2026

**Implementado e publicado em produção em 15/12/2026.** A biblioteca de trilhas, os cartões contextuais,
o roteiro copiável e o retorno estruturado saíram como uma camada de método sobre os dados que o painel já tem.
O painel mostra o que conferir e onde olhar, sem afirmar ilícito, sem ranking de suspeita e sem qualquer efeito
no score. `app/CaminhosBeneficios.php` concentra o catálogo, as regras determinísticas, a validação e os retornos;
`app/Views/painel/_caminhos.php` e `public/assets/js/caminhos.js` desenham a faixa acessível; a rota
`/painel/caminhos` abre a biblioteca; a ação POST `caminho_feedback` grava na tabela `caminho_feedback` (migração
071); `/interno/?p=retornos-caminhos` lê os retornos. A ficha da empresa, a ficha do contrato e a base de
benefícios recebem os cartões aplicáveis. O retorno é estruturado, sem texto livre e sem nome de pessoa ou CPF.

**Provas até aqui.** `php tests/provar_caminhos.php` (30 checagens de regra, retorno, roteiro, termos proibidos,
acessibilidade e ausência de efeito no score); `php tests/provar_painel_http.php` (294 checagens, incluindo rota,
biblioteca, cartões nas fichas, retorno, CSRF e contrato); `php tests/provar_interno_http.php` (65 checagens,
incluindo a página dos retornos); `python -m unittest tests.test_manual_painel tests.test_fluxos` (15 testes);
`python tools/conferir_fluxos.py` (257 regras); `python tools/auditoria_painel.py --desenhar` (27 arquivos e 80
desenhos); manual 1.49 com o capítulo 29 e a ilustração. A página foi conferida em Chromium (desktop), com a
árvore de acessibilidade do navegador e operação do controle "Próximo" pelo teclado. O bloco continua fora do
score e sem dado pessoal novo.

**Suíte e archify.** A suíte Python completa passou com 594 testes (3 ignorados); `provar_menu_painel.php` passou
com 21 checagens e `provar_auditoria_painel.php` com 115. O archify foi regenerado depois do commit e conferiu
em dia com o código; a auditoria foi sincronizada de novo (27 arquivos, 80 desenhos). Commits públicos da
feature: `df39184` (implementação, documentação, manual, fluxos, instalador, testes e auditoria) e `d534204`
(archify regenerado).

**Publicado em produção em 15/12/2026.** A implementação foi portada para a branch privada
`feat/caminhos-verificacao` e enviada pelo `Publicar` `49584899832`, depois do `Qualidade` `49584104925` verde.
A migração 071 foi aplicada antes: `caminho_feedback` existia com 0 linhas. A verificação de produção foi feita do
próprio servidor com uma sessão temporária: `/painel/caminhos` 403 sem sessão e 200 com sessão; a biblioteca abriu
com o título; a ficha `00070112` mostrou a seção e o cartão de contrato; o POST de retorno respondeu 303 para
`/painel/caminhos?aviso=ok` e a linha foi conferida no banco. O retorno de teste foi apagado e o acesso temporário,
revogado.

## Caminhos em lista expansível e menu em duas linhas — 15/12/2026

**Diagnóstico.** O carrossel de caminhos, em `/painel/beneficios`, usava uma faixa horizontal com cartões de 24 rem
e os controles **Anterior**/**Próximo** com a classe `botao-leve`, que não existe no CSS do painel (o painel não
carrega `base.css`). Em 1536 px a lista ocupava 656 px de altura e 2.384 px de rolagem para 1.435 px de largura,
deixando três das seis trilhas fora da vista. Os cartões ainda eram um painel dentro de outro. No menu, a barra
com os 15 destinos do `main` (inclui Alertas de contratação) continuava numa linha acima da largura útil: em
1536 px o conteúdo pedia mais do que os 1.472 px disponíveis. A primeira correção (5162afb) quebrava o grupo
inteiro; o pedido foi quebrar os itens.

**Mudança.** Em `app/Views/painel/_caminhos.php`, cada trilha virou um `details`/`summary` nativo: título e
pergunta ficam visíveis, o restante abre ao clique, e o `details` nasce `open` (sem JavaScript tudo fica
visível). `public/assets/js/caminhos.js` fecha as linhas com JavaScript, reabre a trilha apontada na âncora e
abre todas em `beforeprint`; a biblioteca `/painel/caminhos` também recebe o script. O CSS
`public/assets/css/painel.css` troca os cartões empilhados por linhas com divisórias, conteúdo em duas colunas
no desktop e seleção nativa; o retorno usa `.botao` do painel, não `.botao-leve`. O carrossel e os controles
**Anterior**/**Próximo** saíram. No menu, `public/assets/css/painel.css` usa `flex-wrap: wrap` no `ul` de cada
grupo e `flex: 0 1 auto; min-width: 0` nos grupos, com a barra em `nowrap`; os itens quebram em linhas e os
grupos encolhem sem rolagem horizontal. O manual 1.51, `REQUIREMENTS.md` (RF-CAM-2, RF-CAM-5 e RF-NAR-17),
`ARCHITECTURE.md` (AD-CAM-3 e menu responsivo), o fluxo 19 e a auditoria foram atualizados.

**Provas em 15/12/2026.** No Chromium, a lista fechada tem 428 px de altura em 1536 px (eram 656 px), com as
seis trilhas visíveis e nenhuma rolagem horizontal; a primeira trilha aberta mede 264 px, com o conteúdo em
duas colunas; a biblioteca tem nove linhas de 71 px e zero abertas por padrão. Em 390, 768, 1024, 1280, 1536 e
1920 px, `scrollWidth == innerWidth`, sem rolagem horizontal. No `main`, com os 15 destinos, o menu quebra os
itens em duas linhas em 1480, 1536, 1600, 1680 e 1920 px, sem rolagem horizontal; o botão "Menu" continua
abaixo de 1480 px. `php tests/provar_caminhos.php` e `php tests/provar_painel_http.php` verdes;
`python -m unittest tests.test_fluxos tests.test_auditoria_painel tests.test_manual_painel` (16 testes) verde;
`python tools/conferir_fluxos.py --atualizar` atualizou duas linhas; auditoria regenerada (27 arquivos, 80
desenhos); `python tools/archify_painel.py --verificar` em dia; `python tools/manual_painel.py --verificar`
em dia.

**Publicado em produção em 15/12/2026.** O envio foi seletivo: `app/Views/painel/_caminhos.php`,
`app/Views/painel/caminhos.php`, `app/dados/manual-painel.html` (1.52), `public/assets/css/painel.css` e
`public/assets/js/caminhos.js` foram para `~/doerj`, e os dois assets também para `~/lupalegal.rio`, com
backup. O CSS de produção (15 destinos e arquivos que não estão neste branch) foi copiado e recebeu só os
dois blocos do ajuste; a árvore inteira não foi enviada. O workflow privado
`publicar-ajuste-caminhos-20261215` (`49671328265`) passou; os assets responderam 200 e o painel sem sessão,
403. O código público foi enviado em `origin/feat/caminhos-verificacao` (`5cfeb9b`), com `Qualidade` verde;
o `main` público recebeu o ajuste do menu e as correções de CI (`Qualidade` `49673245966`, verde).

**Atenção para o próximo envio.** A árvore de produção está à frente das branches privadas (inclui os 15
destinos e arquivos que não estão em `feat/caminhos-verificacao`); não usar o `Publicar` de árvore inteira
com este branch enquanto a produção não for reconciliada.

## Piloto juscraper/TJRJ — decisões por empresa (15/12/2026)

**Executado e decidido.** Amostra de 20 empresas (10 do topo da fila e 10 aleatórias com contrato 2020–2026):
107 decisões/processos; 35 partes confirmadas em 5 empresas; 9 processos sem comunicação; 43 sem confirmação; 20
de nome genérico; 0 erros; 11 empresas sem documento. O caminho é `TJRJ cjsg → número do processo → ComunicaCNJ`;
a ementa não é prova. Resultados e decisão em
[docs/indicios/juscraper-tjrj-resultados.md](docs/indicios/juscraper-tjrj-resultados.md). Aprovado para a fase 2
como contexto da ficha, **fora do score**, sem tela pública e sem ranking de magistrado; a implementação da fase 2
fica para a próxima etapa.

## Benefícios fiscais — lista de CNPJs para a carga da Receita (15/12/2026)

**A funcionalidade de benefícios foi publicada em produção em 15/12/2026; a carga local da Receita com a lista ampliada fica para o próximo passo.** `tools/doerj_vinculos.cnpjs()`
passou a somar à lista exportada as raízes com `presente = 1` em `beneficio_fiscal` e as linhas de `beneficio_cppde`
com CNPJ de 14 dígitos, além das contratadas do Diário e do SIGA e dos participantes de licitação. As consultas às
tabelas novas só entram quando `SHOW TABLES` confirma que a migração 064 foi aplicada; `UNION` tira repetições.
O arquivo `CNPJS.tsv` alimenta, no computador local, `receita_socios.py`, `receita_vinculos.py` e
`receita_linha_tempo.py`; a próxima carga deve trazer cadastro, sócios e vínculos também para as empresas que só
apareciam nos benefícios. Os docstrings desses três coletores foram ajustados para dizer que a entrada pode incluir
essas raízes.

**Medição de 15/12/2026.** A lista usada na última carga local tinha 21.987 CNPJs e 21.250 raízes. A união com as
1.706 raízes da SEFAZ e as raízes ligadas da CPPDE chega a 23.889 CNPJs e 22.766 raízes, das quais 1.516 são novas.
A conta é sobre as listas existentes; a carga de 7 GB não foi reprocessada nesta sessão.

**Provas.** `tests/test_beneficios_fiscais.py` passou com 9 testes, incluindo a exportação com as tabelas novas
e o funcionamento sem as tabelas de benefícios; `python tools/conferir_fluxos.py` conferiu 253 regras;
`tests/test_fluxos.py` passou com 10 testes. O manual subiu para 1.47, com o item 28.6 sobre a lista da Receita;
a suíte completa passou com 589 testes (3 ignorados), a auditoria ficou em dia com 27 arquivos e 79 desenhos e o
archify foi regenerado e conferiu em dia.

**Publicado em produção em 15/12/2026.** A versão de produção foi portada para a branch reconciliada e publicada
pelo workflow `Publicar` `49458978366` (CI `Qualidade` `49458638238`, verde), com backup do código anterior e sem
`--delete`. Antes do envio, a migração 064 foi aplicada e as duas bases carregadas: `beneficio_fiscal` com 2.265
registros em 1.706 raízes e `beneficio_cppde` com 1.260 linhas, 724 ligadas (629 por processo e 95 por nome exato
na SEFAZ) e 536 sem ligação. O painel fica em `lupalegal.rio`; `doerj.rio/painel/...` redireciona para lá. Com um
acesso temporário de 24 h, revogado em seguida, a produção respondeu: `/painel/beneficios` 403 sem sessão e 200
com sessão, com as duas bases; a ficha de uma raiz com benefício abriu com a seção e o nó do grafo; o JSON trouxe
`lupalegal.grafo/1` e o nó `beneficio_fiscal`, sem CPF mascarado. A versão de produção inclui a regex de CNPJ
alfanumérico do SIGA e o manual 1.50.

**Carga local da Receita (15/12/2026).** A lista expandida tinha 23.917 CNPJs e 22.794 raízes; a carga local gerou
22.792 empresas com matriz, 6.957 vínculos e 11.518 linhas de detalhe; só 2 raízes não tinham matriz. Os sócios em
produção conferem com o CSV: 21.288 raízes e 49.868 linhas. Backups das quatro tabelas e de `contratacao_empresa`
foram feitos antes da troca. O acesso SSH ficou bloqueado por algumas horas depois de várias conexões e voltou às
12:24; o envio foi feito em uma conexão: **22.792 empresas, 6.957 vínculos e 11.518 detalhes** gravados, edição
2026-10. Os 1.706 raízes de benefício estão no cadastro; a ficha restrita da raiz 00074569 (só de benefício) abriu
com 200, seção de benefícios, nó no grafo e nó no JSON; o acesso temporário foi revogado. O carregador local e o
`doerj_vinculos.py` passaram a mascarar CPF na razão social; 211 ocorrências foram mascaradas no arquivo.
**Cron.** A carga periódica roda em `tools/doerj_beneficios.py`, chamado pelo `doerj_cron.py` depois da confirmação
de CNPJ. A CODIN foi baixada e carregada no servidor (1.260 linhas; 629 por processo, 95 por nome); a SEFAZ-RJ
devolve desafio de navegador no servidor e continua dependendo de execução local com `--navegador`. O venv do
servidor tem `openpyxl`; os coletores estão no repositório e foram mantidos no servidor.

## Benefícios fiscais e incentivos (SEFAZ-RJ e CODIN) — 14/12/2026

**Publicado em produção em 15/12/2026.** A pedido do usuário, o painel passou a guardar e mostrar duas bases
públicas de pessoa jurídica: a consulta da SEFAZ-RJ sobre benefícios fiscais tributários de ICMS de caráter não
geral (`beneficio_fiscal`, migração 064) e a planilha de deliberações da CPPDE/CODIN (`beneficio_cppde`). A SEFAZ já
traz CNPJ; a CODIN não traz, e cada linha é ligada à raiz pelo processo SEI igual ao da SEFAZ, pelo nome exato da
SEFAZ ou por nome já confirmado na Receita, nessa ordem. Linha ambígua fica com raiz nula e não aparece em ficha.
As duas cargas marcam `presente = 0` no que não veio e fazem upsert pelo hash do conteúdo: repetir não duplica e o
histórico não é apagado. Nenhuma tabela guarda CPF.

**Na ficha e no grafo.** A etapa 03 da ficha restrita ganhou a seção "Benefícios fiscais e incentivos", com tabela
da SEFAZ (norma, tipos, início, fim, processo, situação, estabelecimento) e tabela dos pedidos da CPPDE (resultado,
publicação, renúncia estimada, investimento, empregos, processo, município), datas de carga e a origem da ligação.
Uma empresa que só existe nas bases de benefícios abre a ficha, com o selo "só nas bases de benefícios". No grafo,
benefício da SEFAZ vira um nó verde no anel externo de cima; pedido da CPPDE com resultado exatamente "deferido"
é anexado ao nó do mesmo processo ou vira nó próprio. Indeferido e baixado em diligência ficam só na ficha. Sem
benefício, o desenho não mudou; JSON e GraphML levam os nós e arestas `beneficio_fiscal`, sem CPF.

**Tela e menu.** `GET /painel/beneficios` tem as abas SEFAZ-RJ e CODIN/CPPDE, busca por empresa, CNPJ, norma ou
processo, paginação de 50 e link para a ficha pela raiz. Só abre com a sessão do painel. O item "Benefícios fiscais"
entrou em **Cruzamentos**, depois de "Sanções"; a página de entrada lista a tela.

**Provas locais.** `python -m unittest tests.test_beneficios_fiscais` 7 testes OK (parser, planilha, carga em MySQL
descartável, ligação por processo/nome/Receita, ambíguo sem ligação, idempotência e `presente = 0`);
`php tests/provar_painel_http.php` 288 ok e 0 falhas (ficha só de benefícios, tabelas, grafo, JSON, GraphML,
base, 403 sem sessão e volta a 404 sem as linhas); `php tests/provar_menu_painel.php` 0 falhas;
`python -m unittest tests.test_fluxos` 10 OK, `python tools/conferir_fluxos.py --atualizar` 252 regras conferidas;
`python -m unittest tests.test_manual_painel` 5 OK, manual 1.46 regenerado; `php tests/provar_auditoria_painel.php`
0 falhas e `python tools/auditoria_painel.py --verificar` 27 arquivos e 79 desenhos. Em `docs/fluxos` entrou o
documento 19-beneficios e as regras BEN-01 a BEN-05; a cobertura classifica as chamadas novas de
`BeneficiosFiscais`. `php -l` passou nos arquivos alterados. `python -m unittest discover -s tests` passou com
587 testes (3 ignorados); `python -m pytest tests/test_modelo_retroativo.py -q` passou com 13; `tools/lgpd.py`,
`tools/vocabulario.py`, `tools/contraste.py` e `php app/provar_texto.php` passaram. O archify foi regenerado
(`python tools/archify_painel.py`) e conferiu em dia; os desenhos do manual e da auditoria foram gerados e
conferidos. Na conferência visual com `astryx-base.css`, `painel.css` e `tabela-cartoes.css`, a seção de
benefícios ficou legível em 1440 px e em 390 px, sem transbordo horizontal: tabela no desktop e cartões no
celular.

**Limites e pendências.** As duas cargas são sob demanda, ainda não agendadas no cron; a SEFAZ pode exigir um
desafio de navegador, e o coletor aceita JSON baixado pela tela ou `--navegador` (Playwright opcional, fora de
`requirements.txt`). A planilha da CODIN não tem CNPJ: na carga local de teste, 536 de 1.260 linhas ficaram sem
ligação; elas continuam consultáveis na aba da CODIN, fora das fichas. Empresa que só tem benefício não tem, no
painel, contratos das contratadas; o grafo dela mostra a empresa e os nós de benefício. A lista de CNPJs da carga
local da Receita passou a incluir essas raízes (seção de 15/12/2026), então a próxima carga pode trazer o cadastro
e os sócios. A publicação em produção foi feita em 15/12/2026, com a migração 064 e as duas bases carregadas.

## Ficha de contrato com storytelling — 13/12/2026

**Publicado em produção em 13/12/2026.** A ficha restrita de `/painel/contrato?chave=...` deixou a grade de três colunas e passou a uma coluna narrativa em seis etapas, na ordem do HTML: (1) identidade do contrato; (2) por que está na fila, com pergunta e datas antes da pontuação, fatores e as três perguntas; (3) o que já foi encontrado nas fontes, com publicação/vigência e PNCP; (4) quanto custou e como se compara, com valor do SIGA e preço de medicamento; (5) o que mudou ao longo do tempo, com o histórico de publicações; (6) o que conferir agora, com minutas, limites e aviso final.

A pergunta e as datas continuam antes de "de 100 pontos"; os fatores vêm antes da ficha técnica e do custo; as minutas saem do meio da página e fecham a ficha. "O que esta ficha não mostra" passa a aparecer na ficha completa, com o mesmo texto do resumo. Nada muda em score, pesos, fatores, limiares, fontes, regras de casamento, permissões ou no resumo de uma página.

**Provas.** `php tests/provar_painel_http.php` 282 ok e 0 falhas, incluindo "contrato: seis etapas narrativas na ordem do HTML, sem a grade de três colunas". Conferência visual no Chromium com o fixture local: 1440 px no tema escuro e no claro, 390 px no celular e impressão, sem rolagem horizontal; as seis etapas aparecem na mesma ordem em todos. Manual 1.45 regenerado. `python -m unittest discover -s tests` 580 testes, OK (3 ignorados); `tests/test_narrativa_css.py`, `tests/test_manual_painel.py` e `tests/test_fluxos.py` 20 ok; `tools/conferir_fluxos.py` 247 regras conferidas, `tools/auditoria_painel.py --verificar` em dia e `tools/archify_painel.py --verificar` em dia.

**Publicação.** Branch privada `feat/ficha-contrato-storytelling-20261213`, commit `1149eee`, a partir da branch de produção reconciliada. O `Publicar` `49157326841` rodou verde em 50 s, com backup do código anterior no servidor. Os hashes de `contrato.php` e `app/dados/manual-painel.html` batem com o servidor; o `painel.css` no servidor é o blob do commit (LF). Na ficha real de produção, as seis etapas aparecem na ordem, a pergunta vem antes da pontuação, não há grade e não há aviso de PHP; link temporário revogado. Manual de produção 1.49.

## Acabamento das barras de fatores — 13/12/2026

**Publicado em produção em 13/12/2026, por envio seletivo.** As barras de "Fatores mais frequentes" (`/painel/`, `/painel/orgao/{pasta}`) deixaram de ser um bloco teal: o rótulo e o número passaram para a cor de leitura (`--tinta`), com sublinhado discreto no rótulo; a barra ficou com a cor do dado (`--ciano` a `--barra-fim`), sobre um trilho afundado. Cada fator virou uma faixa com divisória, e a linha inteira — não só o texto — é o link que filtra a fila. O número usa o separador de milhar. Nada muda em score, pesos, fatores, limiares, fontes, regras de casamento ou rotas; o gráfico só passou a separar visualmente rótulo, contagem e medida.

**Reaplicado em 13/12/2026, às 16:28.** Um envio da árvore inteira às 15:42 sobrescreveu os dois arquivos com a versão anterior; reapliquei só a mudança sobre o estado atual da produção, com backup em `~/backups/barras-20261213-1628-2`. **Enquanto o commit `94bd586` não estiver na branch que a produção publica, outro envio da árvore inteira reverte de novo.**

**Provas.** `php tests/provar_painel_http.php` (DOERJ_PORT=3307) 281 ok e 0 falhas, incluindo "fatores como rótulo | trilho com barra .fatia-N | número"; `python -m pytest tests/test_manual_painel.py` 5 ok; `python tools/contraste.py` e `php tests/provar_menu_painel.php` ok; conferência visual no Chromium em 1600 px (tema escuro, com a fixture do painel), 612 px e 366 px, e o tema claro. Manual 1.44 regenerado (`app/dados/manual-painel.html`). Na produção, foram instalados só `public/assets/css/painel.css` e `app/Views/painel/_pecas.php`, com backup em `~/backups/barras-20261213-1431`; o sha1 dos dois confere com o local, `php -l` passou, `/assets/css/painel.css` responde 200 com as regras novas e a raiz responde 200. O manual 1.44 e o HTML gerado foram para o repositório público; a página `/painel/manual` em produção continua a versão anterior até o próximo envio do manual.

## Tabela em cartões no celular — 13/12/2026

**Publicado em produção em 13/12/2026, por envio seletivo.** Toda tabela com `<thead>` e linhas simples vira cartões até 760 px: o rótulo da coluna aparece acima do valor, a tabela continua no HTML e sem JavaScript ela continua tabela. O CSS e o JS são carregados pelo layout público (que também serve a área interna) e pelo layout do painel. Ficam de fora as tabelas de chave/valor (sem `<thead>`), as de Créditos (já têm cartão próprio) e as com `rowspan`/`colspan` no corpo, para não deslocar rótulo.

**Provas.** `tests/test_tabela_cartoes.py` 4 ok; suíte completa com 580 testes (3 ignorados); manual 1.43. Em produção, no celular: `/contratos` 2 de 2 tabelas em cartão (330 px), `/prazos` 4 de 4 (360 px), `/creditos` 0 (as 7 tabelas continuam com o cartão próprio), `/painel/auditoria` 2 de 2 (324 px), sem transbordo horizontal em nenhuma; no desktop a tabela continua `table`. O envio foi seletivo (assets + os dois layouts + manual) porque a branch de deploy continua divergente (incidente abaixo).

## Grafo exportável em texto — 13/12/2026

**Publicado em produção em 13/12/2026, por envio seletivo.** O grafo da ficha ganhou **Baixar JSON** e **GraphML** ao lado de "Ampliar o grafo". `app/GrafoExport.php` monta `nos` e `arestas` a partir das mesmas listas da ficha e leva as listas completas, sem o corte visual de 6/8/4; o JSON é `lupalegal.grafo/1` e o GraphML abre em Gephi, Cytoscape e yEd. A rota exige a sessão do painel e não inclui CPF nem CPF mascarado; o nome do sócio vai porque é o elo da relação. O desenho não mudou.

**Provas.** `provar_painel_http.php` 281 ok (3 novos: JSON, GraphML e 403 sem sessão); no fixture, JSON com 9 nós e 7 arestas e GraphML com `<node>`/`<edge>`, sem `***`; na produção, ficha/JSON/GraphML 200 com **21 nós e 20 arestas**, sem CPF, e os dois links no HTML; manual 1.42 e auditoria regenerados; suíte completa com 576 testes (3 ignorados). O envio inicial foi seletivo; depois, a branch reconciliada passou a ser a fonte e o grafo entrou no `Publicar` `49138514211`.

## Incidente de deploy e recuperação — 13/12/2026

O primeiro deploy da ficha saiu da branch `feat/radar-pls-cti`, que estava **atrás** do código em produção, e o `rsync` enviou `app/` e `public/` inteiros. Isso sobrescreveu a home (`lupa.css`), a página de Fluxos (que já tinha o formulário em linha) e outras views do painel. A restauração manual também trocou o grupo de `public/` para `fanara87`; o Apache roda como `nobody` e passou a devolver 403 em `doerj.rio` e `lupalegal.rio`.

**Recuperação.** Restaurei `app/` e `public/` do backup `20261213-0131` (o estado anterior ao primeiro deploy), devolvi a leitura/travessia de `public/` (`chmod 755` e `o+rX`) e reapliquei a ficha com merge sobre esse backup, preservando as funções novas de fila e o CSS novo. Enviei **só** `empresa.php`, `_pecas.php` e `painel.css`, não a árvore inteira. Verificado: home e `doerj.rio` 200, Fluxos 200 com `form class="filtros filtros--fluxos"` e sem o formulário antigo, ficha 200 com as sete etapas e o box novo, `lupa.css` igual ao backup, link temporário revogado.

**Resolvido em 13/12/2026.** A produção foi reconciliada na branch privada `feat/producao-reconciliada-20261213`: ela recebeu a árvore real do servidor (incluindo Radar/TCE), os testes/docs e a auditoria regenerada. `Publicar` `49138514211` implantou a árvore; `49141653770` trouxe TCE (rota/cobertura/migrações) e `49142181528` normalizou `app/public` em 750/640 com ACL. Conferido: home, Fluxos, ficha, grafo, cartões e TCE 200, sem transbordo; TCE 403 sem sessão. A cópia pública `origin/main` segue como espelho; o deploy é pelo repositório privado, sempre a partir da branch reconciliada, nunca da `feat/radar-pls-cti` antiga.

## Ficha de empresa com storytelling — 13/12/2026

**Publicado no repositório público em 13/12/2026.** Commits `be2e61e` (código e testes) e `e6384c9` (manual e documentos); CI "Qualidade" `49064068077` verde. A ficha restrita de `/painel/empresa/...` passou a ser uma coluna narrativa em sete etapas, na ordem do HTML: identidade, motivo da triagem, fontes, relações, composição societária, contratações e o que conferir. A grade de três colunas saiu da abertura; cada etapa tem marcador numerado, título com `aria-labelledby` e o mesmo `painel` interno de antes, agora empilhado. As minutas saíram da abertura e fecham a etapa 07; as sanções subiram para a etapa das fontes (03); o sócio em comum com empresa sancionada ficou na etapa das relações (04), depois dos vínculos.

A frase `sem sinal nesta pergunta` saiu da ficha da empresa, da ficha do contrato e do resumo copiável. No lugar, `pn_sem_sinal()` explica que nenhum fator do grupo apareceu nas bases consultadas e que a ausência não encerra a verificação. Nada mudou em score, pesos, fatores, limiares, fontes, regras de casamento ou permissões; a ficha pública `/empresas/...` não foi tocada.

**Provas locais.** `php tests/provar_painel_http.php` 278 ok e 0 falhas; `python -m unittest discover -s tests` 565 testes, OK (3 ignorados); `php tests/provar_prazos.php` tudo OK; os autotestes de download, extração, temas, carga, relações e prazos OK; `tools/lgpd.py`, `tools/vocabulario.py`, `tools/contraste.py` e `php app/provar_texto.php` OK. Manual 1.41 regenerado; `docs/fluxos` com 247 regras conferidas e `app/dados/auditoria` regenerado. Conferência visual no Chromium com a ficha de teste: 1440 px no tema escuro, claro e impressão, e 390 px no celular, sem rolagem horizontal; as sete etapas aparecem na ordem em todos.

**Publicação.** Código público em `origin/main` (`925516a` de infraestrutura já pendente, `be2e61e` e `e6384c9`). A produção em lupalegal.rio é operada pelo repositório privado e pelo servidor (registro de 12/12/2026); este checkout não tem workflow nem credencial de deploy, então a publicação feita aqui é a do código público, não a do site. O manual 1.41 e a auditoria regenerada seguem no mesmo envio.

**Ajuste visual (13/12/2026).** O box "Score e fatores" foi aliviado: nome, peso e fonte numa faixa, detalhe com medida de leitura e ações numa linha; as três perguntas viraram blocos com a resposta abaixo. Commit `8c17ea9`; sem esconder evidência e sem mudar score, fatores ou textos jurídicos. Em 13/12/2026 o nome do fator passou ao verde-limão do tema escuro e ao verde escuro do tema claro (contraste 4,55:1), a pedido do usuário.

## Relatório executivo (piloto) — 13/12/2026

**Publicado no repositório público em 13/12/2026** (commit `184ae16`, CI `49064899706` verde). `tools/deck_triagem.py` lê só os agregados do cache do score (`Empresas::riscosEmCache()`) e monta um spec 0.1 do [hire-your-mck](https://github.com/brianlee0113/hire-your-mck) (MIT): um deck de 7 slides com gráficos nativos e uma planilha de fontes, uma aba por slide. O texto é em português; o formato exige `meta.language: en-US`. Nome, CNPJ, raiz, detalhe de fator, sócios e CPF não entram: os casos viram "Empresa A", "Empresa B", e uma checagem recusa CNPJ de 14 dígitos e CPF mascarado antes de gravar. A saída fica em `relatorios/`, fora do git.

**Provas.** `python tools/deck_triagem.py --autoteste` ok; `python -m unittest tests.test_deck_triagem` 7 testes ok; `uvx hire-your-mck check` no piloto com 0 falhas e 0 avisos; piloto de 28 empresas da **base de prova** (não produção) com 1 no nível alto, 5 no médio e 22 no baixo, 6 fatores e 5 casos, em 7 slides e 6 abas; os 7 slides foram renderizados e lidos, sem nome, CNPJ ou CPF no PPTX e no XLSX. A checagem de privacidade também compara o spec com os nomes, CNPJs e raízes do cache, mantidos só em memória. A suíte completa passou com 572 testes (3 ignorados).

**Limites.** O anexo é derivado e não é tempo real; não mede quantos casos têm processo no SEI; não conclui nada sobre empresa; e o renderizador não entra no CI (sem `uvx`, só o spec é gravado). A base do piloto é a de prova, não a de produção.

**Próximo passo.** Rodar contra o cache de produção, revisar com a equipe e decidir se o formato continua. Se não acrescentar ao painel e ao manual, é descartado sem tocar no site. O site em si não muda: o anexo é offline e a saída fica em `relatorios/`. Para produção, gere o **spec** no servidor (`--data`) e renderize na estação com `--spec`; o cache, que tem detalhe de fator, não sai do servidor.

## Porte do portal, segunda parte: atraso zerado — 12/12/2026

O que o primeiro porte (fd0d94c) deixou de fora veio pelo mesmo método: junção de três vias por arquivo, com base no portal 3e9d5da e ponta no portal 8c00804. Entraram os coletores (natureza dos itens no PNCP, capa na extração, terceira e quarta passadas da confirmação de CNPJ, SIGA, lances, responsabilização de PJ), o teste retroativo, o módulo **Leis da ALERJ** (`/leis`, com `public/dados/leis.jsonl.gz` e o manifesto), os documentos de indícios, fluxos, medições (só agregados) e consultoria, e os gerados regenerados. O TCE-RJ e as adaptações da cópia pública ficaram com a versão deste repositório.

- **Migrações novas:** 061-siga-lances (portal 057), 062-responsabilizacao-pj (portal 058), 063-responsabilizacao-sem-cgupj (portal 059). As 061 e 062 do portal são do TCE-RJ e não entram, porque aqui são as 055 e 056. `instalar.sql` regenerado.
- **Ficaram de fora:** README, AGENTS, CLAUDE, `config.exemplo.php` e o workflow de publicação, que só tem deploy. Os hashes de commit do histórico privado em `docs/fluxos/versoes.json` viraram `null`.
- **Privacidade:** foram tirados um link com nome de autor e as menções a hospedagem e a SSH que vinham nos arquivos novos. As fixtures de lances trazem o pregoeiro omitido.
- **Provas:** a mesma rodada de provas, com DOERJ_PORT=3307.
  - Verdes: `pytest`, com 580 passando e 1 falha só no Windows, por CRLF em `test_doerj_leis_relacoes`. Também verdes `provar_painel_http`, `provar_leis` (38), `provar_narrativa`, `provar_contratacoes`, `provar_lances_pares`, `provar_esquema` e os `--verificar` de fluxos, auditoria, manual e archify.
  - Não verdes: `provar_interno_http` (CRLF do Windows), `provar_processo` e `provar_fomento` (as classes não existem em nenhum dos dois repositórios) e `provar_observatorio_http` (a rota não existe).
- **Acessibilidade de `/leis`:** a lista, a busca e a ficha da lei foram conferidas pelo HTML cru (um `h1`, `nav`/`main`/`footer`, texto integral da lei) e no navegador com CSS e JS ligados e desligados.
- **Pendente:**
  - Nada rodou em Linux nem no Actions.
  - Os casos `docs/indicios/casos/ideas-fes.md` e `f5-retroativo.md` nomeiam empresas com alegações de imprensa e precisam da revisão do usuário antes de ficarem públicos.
  - Sem CSS, os ícones SVG do layout (`svg.icone`, sem `width`/`height`) aparecem enormes em todo o site público. Isso já acontecia antes deste porte.
  - Alias SSH e pastas do servidor: retirados do HEAD em 12/12/2026. Os scripts de servidor passaram a exigir `DOERJ_RAIZ`, `DOERJ_BANCO_DIR`, `DOERJ_SSH`, `DOERJ_RAIZ_REMOTA` e `DOERJ_TRABALHO_REMOTO`; os docs usam `<raiz>`, `<trabalho>` e `<banco>`. **O histórico público do git ainda tem os valores antigos**: reescrever o histórico é decisão à parte. Ficam o nome da hospedagem em docs e o padrão `doerj-var` no código, que é só o nome relativo da pasta de trabalho.

## Navegação investigativa — 12/12/2026

NAR-3, complemento cartográfico. A cena pública abre um exemplo fictício de sede e execução. A Visão geral usa a malha de municípios da camada Sedes com links e seleção por nome. O destaque indica presença. Sem sedes localizadas, o mapa mantém o contorno sem links. Conferidos o clique no exemplo e a largura da página no Chromium em 320, 390 e 1366 px. A seleção por nome e o link SVG geraram o mesmo destino municipal no teste em 390 px.

NAR-3 e NAR-4 (P0, publicadas em produção em 12/12/2026: 14 arquivos de interface, manual e auditoria conferidos por SHA-256 no servidor, Visão geral renderizada lá; cópia anterior guardada no servidor).

Ajustes publicados em 12/12/2026. O mapa da Visão geral explica que o destaque marca municípios-sede de empresas com risco alto ou médio, que esse risco é a pontuação do painel (indício, não prova) e leva a Como funciona. O filtro de Fluxos passou ao padrão das outras filas (`form.filtros`, rótulos ligados aos campos, botão Limpar): uma linha a partir de 760 px, empilhado no celular, conferido em 1366 e 375 px. Produção roda a versão do portal; as mudanças foram aplicadas sobre os arquivos no ar e conferidas por hash. Entrada por tarefa, perguntas de investigação e retorno às filas. As etiquetas de filtros e a quantidade já existiam. A ficha volta à página filtrada e destaca o item pela chave se ele ainda estiver nela. O retorno vale para as filas principais, sem alterar os resultados adicionais por processo ou fora da fila. Manual 1.28. A entrada continua com noindex e nofollow por ser de acesso restrito. Fora desta etapa ficam busca unificada por objeto, histórico e mudanças de cálculo.

Provas locais em 12/12/2026. Com DOERJ_PORT=3307, `php tests/provar_contratacoes.php` (415) e `php tests/provar_painel_http.php` (278). Também passaram `php tests/provar_narrativa.php` (14), menu, fluxos, auditoria, contraste e sintaxe PHP. Em `python -m pytest -q`, 446 passaram e 3 foram ignorados. Duas verificações de estabilidade do SVG do grafo falharam em uma execução simultânea à prévia e passaram na repetição isolada, sem mudança no grafo nem nas asserções respectivas. Pendente o ensaio com seis pessoas.


O registro detalhado do desenvolvimento até 07/12/2026 ficou no repositório
privado de origem, que guarda também a operação do servidor. Daqui em diante,
cada mudança que vale para o projeto é registrada aqui, com a data e o que mudou
de verdade (não o que se pretendia fazer).

## Narrativa investigativa no painel — 12/12/2026

**Avaliação do [estudo de UX de 12/12/2026](docs/ux-discovery/2026-12-12-painel-narrativa-investigativa.md).** Achados conferidos no código: o resumo da empresa só conta os fatores (perde o motivo) e imprime "— a —" em sanção sem data; a ficha do contrato põe a pontuação antes das datas, que existem no cálculo mas só viajam dentro de uma frase; o total de Prazos é a soma de vencidos, a vencer em 90 dias, sem vigência lida e datas invertidas (a hipótese do estudo, 15.937 + 51, confere com `Prazos::resumo`); Fluxos mostra o total da unidade mas não destaca a queda; os rótulos da visão geral são os citados. "As três perguntas", "Como verificar" e as minutas já existem e são reaproveitados.

**No ar em 12/12/2026** no lupalegal.rio. Este repositório é a cópia pública do piloto, portada em 12/12/2026 do repositório de origem por junção de três vias a partir do primeiro commit público. Medido em produção em 12/12/2026, antes da publicação: 253 contratos com sanção na assinatura, todos com as datas estruturadas; níveis iguais aos de antes (253 altos, 674 médios); o primeiro da fila é o caso do estudo (assinatura 06/10/2025 dentro de 03/10 a 21/11/2025; publicação 08/12/2025, depois do fim). Provas do porte, neste repositório: `provar_contratacoes.php` 415 ok, `provar_painel_http.php` 273 ok, `provar_narrativa.php` 11 ok, `provar_preco_medicamento.php` 13 ok, `provar_prazos.php` 70 ok, `provar_menu_painel.php` 18 ok, `provar_fluxos.php` e `provar_auditoria_painel.php` ok, pytest 427 passed e 1 skipped (inclui `test_doerj_tcerj.py`, manual, fluxos, auditoria e archify); ficha e resumo ainda não relidos no navegador com CSS e scripts removidos neste repositório.

**Cópia pública enviada em 12/12/2026.** O porte está em `main` (commits `fd0d94c`, código, testes e documentos; `b2bf22d`, arquivos gerados), enviado ao GitHub junto com 23 commits do TCE-RJ feitos por outras sessões. O CI "Qualidade" passou nesse envio, pela primeira vez desde 11/12/2026. Provas locais antes do envio: `provar_painel_http.php` 273 ok, `provar_contratacoes.php` 415 ok, `provar_narrativa.php` 11 ok, prazos 70 ok, menu 18 ok, preço de medicamento 13 ok, fluxos ok, `pytest` 427 passed e 1 skipped (inclui o TCE-RJ). Manual 1.27. Migrações novas: 057 (natureza dos itens no PNCP), 058 (participantes das licitações do SIGA) e 059 (preço de medicamento); os coletores dessas tabelas não vieram, então elas ficam vazias aqui até haver carga. Não veio: Leis da ALERJ, lances, teste retroativo e análises de sócios. Ficha e resumo não foram lidos no navegador sem JS e CSS neste repositório; o código é o mesmo lido no repositório de origem. Falha anterior ao porte, ainda aberta: `provar_interno_http.php` (1 de 64, CSV de risco por contrato).

**Fase NAR-1 (P0):** RF-NAR-1 a 4. **Fase NAR-2 (P1 parcial):** RF-NAR-5 a 7. Critério de conclusão: testes PHP e HTTP verdes, manual do painel atualizado e regenerado, página lida com JS e CSS desligados.

**Pendente:** ensaio com seis pessoas (dois perfis por papel), vínculos ligados ao item, histórico de decisões, reconciliação dos universos de sanções. A redação da pergunta C (RF-NAR-8, decisão do usuário de 12/12/2026) entrou junto.

**Recomendações do estudo de UX ainda sem item no plano RF-NAR (comparação de 12/12/2026, só leitura; nem implementadas nem marcadas fora do piloto):**

| Seção do estudo | Recomendação | Prioridade sugerida | Situação |
|---|---|---|---|
| 08, sanções | Na fila, dizer se a assinatura foi antes, durante ou depois do intervalo da sanção; "posterior ao início" não diz se a sanção já tinha acabado. Separado da reconciliação dos universos, que já está pendente. | P1 | pendente |
| 04, resumo da empresa | Legenda dos totais de volume, que contam universos diferentes (ex.: 43 contratos no SIGA × "10 de 92" no resumo); fonte e período quando dois órgãos têm siglas parecidas. | P1 | pendente |
| 07, órgãos e radar | Trocar a leitura por percentil por "maior proporção entre as N pastas comparadas" e abrir os instrumentos que explicam o número. | P2 | pendente |
| 08, PNCP e Tomada de contas | Abrir pela pergunta ("Quais instrumentos exigem conferir a publicação?") e pela fase observada. | P2 | pendente |
| Apêndice, painel de qualidade | Além do rótulo (RF-NAR-7): total revisado, confirmados, descartados, inconclusivos e período. | P1 | pendente |

**O que o porte trouxe junto, porque as fichas passaram a exigir.** "As três perguntas", o roteiro "Como verificar", as minutas, a regra de nível e o contrato só no SIGA; o preço de medicamento (`PrecoMedicamento`), os fatores de concorrentes ligados, capital irrisório, dispensa em série e prorrogações curtas, e o bloco de sócio em comum com empresa sancionada, com `app/indicios.json`. Migrações novas deste repositório, numeradas depois da 056: `057-pncp-natureza-itens` (portal 055), `058-siga-licitacao-participante` (portal 056) e `059-preco-medicamento` (portal 060); `instalar.sql` regenerado. Não vieram os coletores que preenchem essas tabelas (SIGA licitações, preço de medicamento, natureza dos itens do PNCP), nem a Lei da ALERJ, os lances, o teste retroativo e as análises de sócios: sem eles as tabelas ficam vazias e os fatores correspondentes não disparam até haver carga.

## Próximas fases — TCE-RJ (plano de 12/12/2026, a partir do parecer externo)

Requisitos RF-TCE-P0 a RF-TCE-11 em [REQUIREMENTS.md](REQUIREMENTS.md); decisões AD-TCE-2 a AD-TCE-6 em [ARCHITECTURE.md](ARCHITECTURE.md). **Nada deste plano entra no score**, em nenhuma fase.

| Fase | Item | Prioridade | Depende de | Conclui quando | Status |
|---|---|---|---|---|---|
| 0 | Coletor (parcial, inconsistente, fila), classificador (falsos positivos do parecer, citação própria), CPF, rótulos e texto copiado, testes de regressão | P0 | — | testes verdes; 161 documentos reais reclassificados (só 3 mudaram, corrigidos para `citacao`); publicado | publicado em 12/12/2026 (portal ee283ca); 15 raízes reclassificadas em produção, iguais à reclassificação local |
| 0 | Painel mínimo de cobertura, núcleo (RF-TCE-4) | P0 | coletor | prova HTTP com banco conhecido | publicado em 12/12/2026 |
| 0 | Cobertura, complemento: última consulta válida separada da tentativa, raízes que caíram de documentos > 0 para 0, descartados por formato, P95 da idade (RF-TCE-4) | P0 | migração em `tcerj_consulta` | prova HTTP com raiz que perdeu documentos e erro depois de consulta válida | publicado em 12/12/2026 (migração 062 no portal) |
| 1a | Experimento dos 20 PDFs, 4 por grupo, com a matriz completa (RF-TCE-8) | P1 | fase 0 | `docs/tcerj-pdfs-experimento.md` com a taxa de mudança de classificação e a decisão AD-TCE-7 | **feito 12/12/2026**: muda 10 de 20; decisão: documento inteiro |
| 0 | Prorrogação de prazo não é medida nova: recorte com essa natureza vira `mencao` (RF-TCE-12); 12 dos 27 documentos com medida na bateria são prorrogação | P0 | experimento | teste; reclassificação das 15 raízes em produção | implementado (lupalegal 2c204ef, portal c827a61); publicado em 12/12/2026: 15 raízes reclassificadas sem erro, 161 documentos (pagamento 11, débito 4, autora 2, menção 144), igual à reclassificação local |
| 1a | Regra de dispositivo melhorada medida nos 20 PDFs (âncoras DEFIRO, INDEFIRO, DECIDO, VOTO:); modelo de linguagem só se a regra falhar, com decisão do usuário | P1 | experimento | taxa de dispositivo e resultado certo nos 20 | **medido 12/12/2026**: dispositivo 20/20 pela última âncora; medida sobre a empresa por regra 13/20, sem resultado nem papel. Decidido pelo usuário: modelo de linguagem só no dispositivo (AD-TCE-8) |
| 1a | Validação do modelo nos 20 dispositivos: acerto de medida contra o gabarito da matriz, resultado e papel conferidos, custo medido por documento; Haiku 5.5 primeiro; Opus 5.5 só se o Haiku ficar abaixo de 18/20 | P1 | AD-TCE-8; credencial da API na máquina local | acerto ≥ 18/20 na medida e custo por documento registrado em `docs/tcerj-pdfs-experimento.md` | **feito 12/12/2026**: prompt v2, medida 19/20 nos três modelos; resultado Opus 14/14, Sonnet 9, Haiku 8. Escolhido Opus 5.5, cerca de US$ 0,02 por documento. Ressalva: o prompt foi calibrado nos mesmos 20; a taxa sai do lote da RF-TCE-9 |
| 1b | Medir quantos documentos cada raiz tem fora da bateria (amostra de raízes pela API de busca, sem baixar PDF), para estimar o custo total | P1 | — | número de documentos por raiz e custo estimado da coleta completa | **feito 12/12/2026**: amostra de 100 raízes sorteadas, 97 sem documento e 3 com 1 cada; universo de 14.740 raízes; estimativa de cerca de 440 documentos (150 a 1.240), cerca de US$ 9 com o Opus, com teto pessimista de cerca de US$ 280. A cauda das empresas grandes só aparece com a varredura completa, que o cron faz em cerca de 24 dias. Detalhes em `docs/tcerj-pdfs-experimento.md` |
| 1b | Leitura do dispositivo por modelo (RF-TCE-13): migração, `tools/doerj_tcerj_dispositivo.py`, testes | P1 | AD-TCE-8, AD-TCE-9 | testes verdes; primeira execução em produção com custo registrado | **publicado 12/12/2026**: migração 063 aplicada; primeira execução manual com teto de 30 chamadas: 30 leituras ok, nenhuma recusa ou erro, US$ 0,67 (108,6 mil tokens de entrada, 11,7 mil de saída). Contra o recorte: das 11 "pagamento", 8 confirmadas e 3 sem medida no dispositivo; das 13 "menção", 6 com medida; 4 débitos e 3 autoras confirmados. Documentos: 30 ok, 1 erro_pdf, 1 sem_dispositivo. No cron desde 12/12/2026: etapa depois da busca, teto de 50 chamadas por execução (cerca de US$ 1,10, dias úteis às 9h15), chave em `<trabalho>/anthropic.env` lida por `--chave-arquivo`; falha da etapa não derruba o cron. **Falta**: conferência humana das primeiras 30 (primeiro lote da RF-TCE-9); trocar a chave da API, exposta numa saída de diagnóstico |
| 1a | Linha do tempo integrada: tipos de data, três níveis de vínculo, filtros GET (RF-TCE-7) | P1 | fase 0 | testes de `linhaDoTempo`; TCE-RJ ausente na página pública | pendente |
| 1a | Validação contínua: 15 aleatórios + 15 dirigidos por lote, IA independente às cegas, segunda leitura, conferência humana periódica (RF-TCE-9) | P1 | `versao_classificador` (pode entrar na migração da fase 0) | primeiro lote conferido e registrado | pendente |
| 1b | Medida, resultado e papel separados, lidos do dispositivo do PDF, com os 9 casos sintéticos (RF-TCE-5) | P1 | coleta por documento; regra de dispositivo | testes dos 9 casos; 15 empresas reclassificadas | pendente |
| 1b | Agrupamento cronológico por processo, sem propagar afastamento; deduplicação só na tela (RF-TCE-6) | P1 | RF-TCE-5 | prova HTTP com aplicação e afastamento no mesmo processo | pendente |
| 1b | Coleta uma vez por documento, texto com CPF mascarado e descartado depois da extração (AD-TCE-5, RF-TCE-11) | P1 | experimento (favorável, 12/12/2026) | migração estrutural; medição de quantos documentos cada raiz tem fora da bateria | pendente; antecipado da fase 2 |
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

Migração 055 (`tcerj_consulta`, `tcerj_voto`, com relator e colegiado extraídos da sessão), `tools/doerj_tcerj.py` (testado em `tests/test_doerj_tcerj.py`; rodado de verdade contra a API para uma raiz real, que gravou 3 votos), etapa no cron depois da CGU, seção `c-tce` na ficha e no resumo, linha "TCE-RJ" no bloco da triagem, manual 1.25. Nada disso pontua. Ainda não aplicado em produção; a varredura inicial começa quando a migração e o cron forem publicados. Registra como pendente a lente do controle externo (proposta em REQUIREMENTS.md).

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

## Receita e benefícios — 15/12/2026

**Concluído.** Lista expandida (23.917 CNPJs, 22.794 raízes) validada; carga local gerou 22.792 empresas, 6.957
vínculos e 11.518 detalhes; sócios (21.288 raízes, 49.868 linhas) conferidos; envio em 15/12/2026; ficha 00074569
(só de benefício) 200 com seção, grafo e JSON; backups antes da troca; cron dos benefícios no `doerj_cron.py`
(CODIN agendada; SEFAZ exige navegador); CPF na razão social mascarado (211 ocorrências). A linha do tempo histórica
(`empresa_evento`) das novas raízes não foi recalculada nesta rodada; a edição atual do cadastro é 2026-10.

## Menu do painel sem rolagem horizontal — 15/12/2026

**Diagnóstico.** Em 1536 px de largura CSS (o print de 1920 px a 125%), a barra do menu com 14 destinos media 1577 px contra 1472 px úteis do cabeçalho: a página ganhava rolagem horizontal e "Visão geral"/"Auditoria" ficavam cortados. O limiar de 1480 px continuava o mesmo depois de Benefícios fiscais e Auditoria entrarem; a faixa de 1480 a 1599 px escondia só os rótulos dos grupos, e os itens já somavam o excesso.

**Mudança.** Em `public/assets/css/painel.css`, a barra do desktop usa `gap: .4rem` e `flex-wrap: wrap`; os grupos usam `padding-left: .4rem`; os links usam `gap: .18em` e `padding: .45rem .26rem` (`.55rem` na vertical entre 1480 e 1599 px, mantendo o padding horizontal); os itens ficam sem gap entre si. Se um destino novo não couber, os grupos passam inteiros para a linha seguinte em vez de gerar rolagem horizontal. O botão "Menu" continua abaixo de 1480 px, com a mesma marcação e os mesmos grupos. Sem mudança no HTML, nas rotas, nos dados ou no score; `tests/provar_menu_painel.php` ganhou 2 conferências do contrato de CSS; o manual 1.48 registra a regra e o HTML foi regenerado.

**Provas em 15/12/2026.** No Chromium com a fonte do projeto, `scrollWidth == innerWidth` em 360, 390, 768, 1024, 1280, 1366, 1440, 1480, 1536, 1599, 1600, 1680, 1746 e 1920 px; os 14 destinos ficam em uma linha a partir de 1480 px (1413 px de conteúdo em 1440 px úteis a 1480 px e 1472 px a 1536 px); acima de 1600 px os rótulos dos grupos aparecem; abaixo de 1480 px aparece o botão "Menu". Capturas em 1480, 1536 e 1920 px, no tema claro. `php tests/provar_menu_painel.php`: 21 ok e 0 falhas; `python -m unittest tests.test_manual_painel -v`: 5 ok; `python tools/manual_painel.py --verificar`: HTML em dia.

**Ajuste de quebra dos itens (15/12/2026).** Com o 15º destino (Alertas de contratação), a barra passou a quebrar os itens dentro de cada grupo: `.cab__nav` fica em `nowrap`, `.cab__grupo` usa `flex: 0 1 auto; min-width: 0`, o `ul` usa `flex-wrap: wrap` e a faixa compacta não fixa mais `nowrap` nos itens. Medido no Chromium em 1480, 1536, 1600, 1680 e 1920 px: os itens ocupam duas linhas por grupo e a página não rola horizontalmente; o botão "Menu" continua abaixo de 1480 px. `tests/provar_menu_painel.php` 21 ok; manual 1.51 regenerado.

**Publicação.** Publicado em produção em 15/12/2026 por envio seletivo, junto da lista expansível de caminhos;
o CSS de produção com os 15 destinos recebeu as regras do menu sem trocar a árvore inteira. O `main` público
recebeu o ajuste, a regeneração de archify/auditoria e as correções de migração 066 nas provas de contratações;
`Qualidade` `49673245966` verde.

## Inexigibilidade em série (caso Empresa A) — 15/12/2026

**Feito.** (A) `licitacao()` em `tools/doerj_contratacoes.py` passa a reconhecer "DECLARO a inexigibilidade/dispensa de licitação" e "inexigibilidade ... AUTORIZO/RATIFICO", sem mudar a ordem das fases; a janela de leitura da empresa nesses dois casos vai a 1.600 caracteres depois da decisão (o despacho da SEGOV traz a empresa e o CNPJ no fim de um objeto longo), e o `trecho` gravado segue com 1.000. Os dois despachos da Empresa A (fixture `tests/fixtures/inexigibilidade_declaro.json`) saem como inexigibilidade com a empresa de raiz 11222333 (CNPJ com e sem traço). (B) Alerta fora do score (RF-INX-2): `Empresas::serieInexigibilidade`, `rotinaInexigibilidade`, `reforcosInexigibilidade`, as chaves `serie` e `reforcos` de `inexigibilidades()`, a lista `inexigibilidadesEmSerie()` (uma consulta ao SIGA com a Receita, mais `TomadasContas::contagemPorRaiz`, uma consulta ao Diário, em cache da versão do score), o aviso na ficha do painel e a página `/painel/inexigibilidade-em-serie` (menu Cruzamentos, manual 1.49, capítulo 29, fluxograma 20, regras INX-01..04, 257 no catálogo).

**Provas em 15/12/2026.** `python -m unittest discover -s tests`: 596 testes, 2 do archify dependem do commit do código (refeitos num segundo commit); `tests/test_doerj_contratacoes.py`: 48 testes, 2 novos. `tests/provar_contratacoes.php` e `tests/provar_painel_http.php` com os casos da Empresa A (2 unidades, 3 contratos, R$ 38.799.560,13, 2025-12-09 a 2026-02-27; 200 dias, R$ 4,9 mi e uma unidade só dão null; empate pelo maior valor; rotina; reforços sem o capital de 5,0%; página 200 com sessão, 403 sem).

**Falta:** publicar, reprocessar os atos "declaro" em produção, conferir a lista.

## CNAEs secundários e alerta de contrato fora do ramo (RF-INX-3, RF-INX-4) — 15/12/2026

**Feito.** (C) `tools/receita_vinculos.py` leva `cnaes` (principal e secundários de todos os estabelecimentos da raiz, de qualquer situação, ordenados e sem repetição); migração `065-empresa-cnae.sql` (e `instalar.sql`); `tools/doerj_vinculos.py` troca `empresa_cnae` junto de `empresa_receita`, com `principal=1` no CNAE da matriz, e avisa sem tocar na tabela se o JSON não traz `cnaes`. (D) `Empresas::categoriaRamoObjeto` (a função `categoriaObjeto` já existia, do score: o nome novo evita a colisão), `ramoForaDoPrincipal`, `foraDoRamo` (ficha), `foraDoRamoLista` (cache), bloco `_fora_do_ramo.php` depois da inexigibilidade, reforço "ramo do contrato só em CNAE secundário" e a página `/painel/inexigibilidade-em-serie` virou "Alertas de contratação" (duas seções; o menu segue com 15 destinos). Manual 1.50 (capítulo 29), fluxograma 20, regras INX-05..08 (261 no catálogo), T04 com `no_portal: sim`.

**Provas em 15/12/2026.** Python: `python -m unittest discover -s tests` verde (testes novos de `cnaes` com e sem a chave no carregador e na leitura da Receita); PHP: `provar_contratacoes.php` e `provar_painel_http.php` com as categorias, o ramo (Empresa A 8599604, Empresa C 7500100, compatível e sem cobertura devolvem null), a ficha com e sem o bloco, a página com as duas seções e o 403 sem sessão.

**Falta:** regenerar o SAIDA.json com os ZIPs de 2026-10, aplicar a migração, carregar e publicar.

**Preço por unidade (RF-PU-1 a RF-PU-6, AD-PU-1 e AD-PU-2, 15/12/2026).** Feito: migração `066` (quantidade, unidade e valor em `licitacao_publicacao`; os três e `valor_num` em `contratacao_instrumento`); `preco_unidade` e `preco_unidade_extrato` em `tools/doerj_contratacoes.py`; carregador `tools/doerj_siga_itens.py` (itens do SIGA em `siga_item` e `siga_item_preco`, depois do `doerj_siga.py` no cron); `Empresas::precosUnidade` e `precosUnidadeLista` (siga, despacho e extrato, o mesmo contrato uma vez), bloco da ficha, seção `#preco-unidade` da página Alertas de contratação, manual 29.4 e regras PRU-01..03; fora do score. **Falta:** aplicar a 066 no servidor, trocar o cron, carregar os itens e reprocessar `doerj_contratacoes.py --carregar` para preencher despachos e extratos.

## Método de leitura de casos (RF-MET-1 a RF-MET-6, AD-MET-1) — 15/12/2026

**Feito.** `app/Leitura.php`: achados em quatro partes (fato com fonte, raridade "N de M", explicações legítimas com o documento que decide, família) para todos os fatores de `Empresas::PESOS` e para os nove alertas de contexto (série de inexigibilidade, fora do ramo, três de preço, porte contratado, divergência SIGA x PNCP, divergência Diário x SIGA, sócio perto do contrato); graus (anotação, pista), grau do caso e `padrao_desde` (pistas de 3 famílias em 24 meses, contadas pela data do fato); taxas de base numa passada sobre os fornecedores privados com contrato desde 2019, em cache pela versão das regras. Migração `067` (`achado_historico`, `caso_historico`) e `backend/db/instalar.sql` regenerado. `tools/leitura_casos.php` (`--diario [--bloco N/M]`, `--reconstruir`, `--semanal`, `--mensal`), `tools/aquecer_alertas.php` (inexigibilidade, fora-do-ramo, preco-unidade, leitura, cada uma num processo) e as linhas novas no cron (`tools/doerj_cron.py`: `passos_da_leitura`). Painel: "Leitura do caso" no início da etapa 07 (`app/Views/_leitura_caso.php`), "Casos com padrão" em #casos nos Alertas de contratação, página `/painel/relatorios` (lista, leitura e JSON), item de menu "Relatórios" (16 destinos), documentos de `Leitura::caso` na minuta de LAI. `docs/indicios/casos/rotulos.json` com os quatro casos. Manual 1.52 (capítulo 30), `conferir_fluxos --atualizar` e `auditoria_painel` regenerados. Calibragem do salto de preço por unidade (RF-PU-2): 100 unidades ou mais e fornecedor privado, ordem por excesso, cache `preco-unidade-3`.

**Provas em 15/12/2026.** `php tests/provar_leitura.php` (sem banco: famílias, Empresa A sintética vira padrão em 27/02/2026, 3 pistas da mesma família e 3 famílias espalhadas não são padrão, anotação não conta, raridade acima de 10% vira anotação, quatro partes, vocabulário, relatórios e falha); `provar_contratacoes.php` (banco real: fontes, contradições novas, histórico, reconstrução, calibragem do salto); `provar_painel_http.php` (ficha, #casos, relatórios, JSON, 403 sem sessão); `provar_menu_painel.php`; `python -m unittest tests.test_doerj_cron tests.test_manual_painel`.

**Falta.** Aplicar a migração 067 em produção; rodar `aquecer_alertas.php` (as quatro) e `leitura_casos.php --reconstruir` e `--diario` para medir o universo, as taxas de base e o tempo; conferir o topo da lista de casos em produção (regra de falsos positivos); conferir os relatórios semanal e mensal. RF-MET-7 e RF-MET-8 (IA) ficam para depois.

**Calibragem do método (15/12/2026).** Primeira execução em produção: 86 padrões. Corrigido em `app/Leitura.php`: universo e achados sem ente público, estatal e serviço regulado (tira 12); divergências SIGA x PNCP e Diário x SIGA sem valor zero e sem razão de unidade de período (2 a 60 vezes); janela de 24 meses pela última evidência (`ate`), com aviso de "data da primeira observação" quando o fator não tem data; `leitura_casos.php --reconstruir --refazer`. `foraDoRamoLista` ganhou `ate` (cache `inex-serie-2|de-ate`). Falta: limpar as duas tabelas de histórico em produção e rodar `--reconstruir`, `--diario` e conferir o novo número de padrões.

**IA redatora e contraditora (RF-MET-7, AD-MET-2), 15/12/2026.** Feito: migração 068 (`ia_leitura`), `tools/leitura_exportar.php` (achados A1.. sem pessoa física, assinatura sha1), `tools/leitura_ia.py` (prompts e travas da validação; redatora `red-2`, contraditora `con-1`; teto de chamadas; recusa e erro tratados), passo semanal no cron antes do `--semanal` (`--lote 30 --max-chamadas 60 --chave-arquivo <trabalho>/anthropic.env`), seção "IA" com amostra de 3 resumos no relatório semanal e resumo/explicações na ficha só com assinatura igual. Provas: `tests/test_leitura_ia.py` (cliente falso), `provar_contratacoes.php` e `provar_painel_http.php`. **Falta:** aplicar a migração 068 em produção, criar `<trabalho>/anthropic.env` e conferir a primeira execução (segunda-feira) e a amostra do relatório.

**Ficha e fila do TCE-RJ (15/12/2026).** Sem consulta, a ficha diz "ainda não pesquisado no TCE-RJ" com a contagem de empresas pesquisadas (`Empresas::progressoTcerj`) e o link do site do Tribunal; a fila de `tools/doerj_tcerj.py` passa a pôr casos padrão e pista (`caso_historico`) na frente; a linha "Indícios" da triagem traz a leitura do caso (etapa 07) em vez de só "nenhum fator". Testes: `FilaTest`, `provar_painel_http.php`.

**Leitura por órgão (RF-ORG-1 a RF-ORG-5, AD-ORG-1), 16/12/2026.** Feito: `Leitura::orgao*` (fonte em cache, avaliação pura por janela de 24 meses, cortes dos 10% gravados, achados em quatro partes, minuta de LAI), migração 069 (`orgao_historico`), `leitura_casos.php --diario/--reconstruir` fazem empresa e órgão (órgão em processo próprio), alvo `orgaos` em `aquecer_alertas.php` e no cron, seção "Leitura do órgão" em `/painel/orgao`, lista "Órgãos com padrão" nos alertas, órgãos nos relatórios semanal e mensal, manual 1.55 (30.6). Testes: `provar_leitura.php`, `provar_contratacoes.php`, `provar_painel_http.php`. Falta: aplicar a 069 em produção, rodar `aquecer_alertas.php orgaos` e `leitura_casos.php --reconstruir`, medir o tempo de CPU e conferir que SERGB é padrão com as quatro famílias e SEGOV e SETRAB não (RF-ORG-6, a IA do órgão, fica para depois).

**Leitura por evento (RF-EVT-1 a RF-EVT-6, AD-EVT-1), 17/12/2026.** Feito: `app/Eventos.php` (catálogo em `app/dados/eventos.json` com o Rio Innovation Week, vocabulário genérico, casamento por palavra inteira, cinco sinais por edição, corte dos 10% só com 30 edições ou mais, achados nas quatro partes, grau, vigente e encerrado, minuta de LAI por unidade, candidatos semanais), `app/Dossies.php` (dossiês de um diretório fora do git, conversor Markdown em PHP), páginas `/painel/evento/<id>`, `/painel/dossies` e `/painel/dossies/<slug>`, seção "Eventos" nos alertas, "Contratos em eventos do catálogo" na ficha da empresa e na página do órgão, bloco "Eventos" no relatório semanal, `aquecer_alertas.php eventos` e `eventos-candidatos` no cron. Provas: `tests/provar_eventos.php` (pura, no CI) e as rotas novas em `provar_painel_http.php`. Sem migração. **Falta.** Rodar o aquecimento em produção e medir o tempo (meta: dentro de 120 s de CPU); criar o diretório de dossiês no servidor e a chave `dossies_dir` se o padrão não servir; com 6 edições no catálogo hoje, todo achado é anotação até o catálogo chegar a 30 edições (confirmar mais eventos a partir dos candidatos do semanal); histórico por evento e IA (RF-EVT-7 e RF-EVT-8, P2).

**Dossiês em produção, 17/12/2026.** Os oito arquivos já estavam em pasta privada no servidor desde as 14h34, mas a página dizia que não havia dossiê, por falta de permissão de leitura. Feito: permissão corrigida; um arquivo que não era dossiê saiu da pasta; linha de data de quatro dossiês no formato "Dados de produção do Lupa em dd/mm/aaaa". O aviso dizia "revisado por pessoa", o que era falso: passou a dizer que o texto foi escrito com IA e ainda não foi revisado (`app/Dossies.php` e `app/Views/painel/dossies.php` enviados por patch, backup em cópia de segurança privada). Conferido: as duas rotas dão 403 sem sessão e `Dossies::listar()` no servidor lista os sete. Depois, a coluna Revisão com o selo "não revisado" em cada linha (o comentário inicial `<!-- revisado em dd/mm/aaaa -->` troca o selo pela data), publicada por patch com backup em cópia de segurança privada; os dois arquivos no servidor batem com o commit, os sete aparecem como não revisados. Ainda em 17/12/2026: o conversor de Markdown dos dossiês quebrava item de lista escrito em várias linhas (item cortado, parágrafo solto e numeração recomeçando); corrigido, com prova em `tests/provar_eventos.php`, e publicado. Um dos dossiês foi conferido por IA contra o banco de produção e corrigido fora do git, com a lista de correções no próprio texto e a cópia anterior no backup do servidor. Conferência por IA não conta como revisão: o selo continua "não revisado". **Conferência dos sete dossiês, 17 e 18/12/2026.** Cada dossiê foi conferido por IA contra o banco de produção (SIGA, Receita, Diário, CEIS) e corrigido fora do git, com cópia anterior em cópia de segurança privada (local e servidor) e uma seção "Conferência" no fim de cada texto dizendo o que bate, o que mudou e o que não foi conferido. Tipos de erro achados, para o método: contrato de patrocínio contado como compra de espaço; preço por m² aplicado a contrato que não segue a tabela; total com registro cancelado; contagens e datas de início que mudam conforme a janela (ementa x texto do ato); unidade contratante citada sem contrato no SIGA; achados que viraram desatualizados porque a regra mudou depois do texto (as correções de 17/12 em consórcio, eventos climáticos, quantidade 1 e SIGA x PNCP; os alertas de série, de fora do ramo e de emergência repetida). Também se acharam fatos novos no Diário que o texto não tinha, como sindicâncias publicadas depois. Ajustes de forma: raiz no formato `raiz NNNNNNNN` para virar link da ficha; nome ambíguo resolvido pelo próprio critério do texto (quem cumpre a regra descrita), não por fonte externa; o ruído de "colunas misturadas" foi confirmado no texto dos atos. Conferência por IA não é revisão: o selo de todos continua "não revisado". **Falta:** ler as páginas com sessão; revisão por pessoa dos sete textos.

**Leitura por empresa para fundação e associação (16/12/2026).** Feito: `Leitura::fontes` usa `raizesPrivadas(true)` (2xxx, 3069, 3999); `montar` descarta `capital_irrisorio`, `porte_contratado` e `socio_perto_contrato` de 3xxx e `fora_do_ramo` e `heterogeneo` quando o CNAE é da divisão 94; `Leitura::roteiro` acrescenta a fundação de apoio, a OSC e o contrato de gestão aos achados de modalidade de 3xxx; `Empresas::foraDoRamoLista` e `precosUnidadeLista` ganham a variante com 3069 e 3999 (cache próprio, aquecida por `aquecer_alertas.php fora-do-ramo` e `preco-unidade`). A versão das regras muda sozinha (hash de `Leitura.php`). Provas: `tests/provar_leitura.php` (6 checagens) e `tests/provar_contratacoes.php` (universo, achados e `caso_historico` da associação; fornecedor 3xxx em padrão no sinal "fornecedores" do órgão). **Falta em produção:** aquecer as listas, `leitura_casos.php --reconstruir --refazer` e `--diario`, medir o universo e as taxas, conferir o topo da fila (regra de falsos positivos) e o tempo de CPU das duas listas novas (limite de 120 s por processo, não medido).

**Achados datados pelo fato (16/12/2026).** `Empresas::riscos` passa a registrar `datas` [desde, ate] por fator (concentração, dispensa em série, fracionamento, escalada, recém-aberta, capital irrisório, heterogêneo, sanções, sócio sancionado, situação) e `Leitura::montar` as leva ao achado; `ate` "hoje" vale enquanto durar (`avaliar`). Só o vínculo estrutural sem data na fonte fica sem data (lista em `docs/indicios/metodo.md`, seção 3). Prova: 7 checagens novas em `tests/provar_leitura.php` e 1 em `tests/provar_contratacoes.php`. **Falta:** em produção, `leitura_casos.php --reconstruir --refazer` para reavaliar os padrões e conferir quais caem (Angel's, Construir Facilities, CNS, Hydra, Engesan).

**Padrão vigente x encerrado (16/12/2026).** Medido em produção depois da datação: dos 68 padrões, 38 valem hoje e 30 convergiram no passado. `Leitura::avaliar` devolve `padrao_ate` (null = vigente; migração 070 em `caso_historico`, gravada pelo diário e pela reconstrução); alertas em duas tabelas (vigente, encerrado com "Padrão de" e "até"), ficha, fila do TCE-RJ e lote da IA só com o vigente, semanal com os padrões encerrados na semana, fornecedor em padrão do órgão pelo intervalo. Prova: `tests/provar_leitura.php`, `provar_contratacoes.php`, `provar_painel_http.php`, `test_doerj_tcerj.py`, `test_leitura_ia.py`. **Falta:** em produção, aplicar a 070 e rodar `leitura_casos.php` (o diário preenche `padrao_ate`; `--reconstruir --refazer` para os reconstruídos) e conferir que a contagem fecha em 38 vigentes e 30 encerrados.

**Emergência repetida na mesma unidade (RF-MET-9, 17/12/2026).** Feito: `Leitura::emergenciaRepetida` (pura: rodadas a 30 dias, janela de 24 meses, corte `max(3, p90 + 1)` relativo à unidade, 3 para unidade com menos de 10 pares), fonte em `Leitura::fontes` (chave `emergencia`), achado `emergencia_repetida` na família modalidade com título, explicação legítima e documento que decide, `docs/indicios/metodo.md` (seção 3 e lista de sinais), manual (capítulo 30). Provas em `tests/provar_leitura.php`. Medida em produção: 36 pares.

**Emendas parlamentares da ALERJ (RF-EMD-1 a RF-EMD-6), implementado e publicado em 17/12/2026.** Especificação em `docs/superpowers/plans/2026-12-17-emendas-alerj.md`; commits `3125db0` (código, provas, manual cap. 33, fluxo 23) e os de regeração do archify e da auditoria. Feito: migração 075 (`alerj_emenda`; renumerada: a 074 é o índice da busca), `tools/doerj_alerj_emendas.py --carregar [--arquivos PASTA]` (timeout de 120 s: no servidor algumas respostas levam ~30 s para começar), passo no cron depois da CGU, CNPJs no `doerj_vinculos.py --exportar`, `app/Emendas.php`, `/painel/emendas` (menu depois de "Sanções"), bloco na etapa 03 da ficha e ficha aberta para entidade só com emenda. Provas: `tests/test_alerj_emendas.py` (19, com carga em banco de teste), `tests/provar_emendas.php` (16), rotas em `provar_painel_http.php`, `provar_menu_painel.php`; suíte unittest inteira 651 OK. Parser conferido com os arquivos reais fora do repositório: 2026 com 1.182 emendas, 310 CNPJs, 0 inválidos, execução em 1.182, pago R$ 118,4 mi; 2025 com 856, 165, 0, 856. A hospedagem alcança `cgpof.alerj.rj.gov.br` (curl e Python, 17/12/2026). **Produção (17/12/2026):** arquivos por merge de três vias sobre os de produção (que tinham mudanças próprias em 14 dos 23; no cron, mantida a remoção do passo de responsabilização feita lá; no `doerj_vinculos.py`, mantido o CNPJ alfanumérico), CRLF preservado, cópia em cópia de segurança privada; 075 aplicada; primeira carga pelo coletor no servidor: 2026 com 1.182 emendas (310 CNPJs, execução em todas, pago R$ 118,4 mi) e 2025 com 856 (165, pago R$ 151,2 mi), 0 CNPJ inválido. `Emendas::lista` em produção: 263 entidades privadas, 385 emendas, R$ 61,3 mi; 34 com contrato no SIGA; 23 com emenda impedida; 0 com sanção; 221 sem cadastro da Receita. **Falta:** ler `/painel/emendas` e uma ficha com sessão (curl do servidor recebe 406 do filtro da hospedagem); a próxima exportação de CNPJs para a Receita já inclui as emendas, e as 221 entidades ganham cadastro e sócios na carga seguinte.


**CADIM da ALERJ (RF-CAD-1 a RF-CAD-6), implementado e publicado em 18/12/2026.** Especificação em `docs/superpowers/plans/2026-12-18-cadim-alerj.md`. Medido: paginação do site quebrada (página 2 em diante dá 200 com aviso de erro); filtro por tipo traz os 48 registros; 26 com CPF sob o rótulo "CNPJ"; 22 PJ (21 raízes, 11 vigentes); 7 raízes com contrato no SIGA, 5 já no CEIS/CNEP, 6 nas sanções do SIGA. **Feito:** migração 077 (`alerj_sancao`), `tools/doerj_alerj_cadim.py --carregar [--arquivos PASTA]` (um pedido por tipo, pausa de 2 s, recusa a carga inteira com aviso de erro, página fora do formato, registro incompleto, total < 30 ou < 80% do anterior; CPF descartado sem gravar nem imprimir), passo no cron depois das emendas, `Sancionados::cadim`/`cadimPorRaiz` (alcance pelo tipo), seção "CADIM da ALERJ" em `/painel/sancionados`, bloco na etapa 03 da ficha, `Emendas::lista` com o CADIM na sanção, manual (seção 24.1, v1.64) e fluxo 24 (CAD-01..09). Provas: `tests/test_alerj_cadim.py` (15), `tests/provar_sancionados.php` (23), blocos em `provar_painel_http.php`; parser conferido com as cópias reais fora do repositório: 48 registros, 22 PJ, 26 PF descartados, 0 inválidos. **Próximo:** publicar (aplicar a 077, primeira carga) e conferir `SELECT COUNT(*) FROM alerj_sancao WHERE LENGTH(cnpj) <> 14` = 0. **Produção (18/12/2026):** arquivos por merge de três vias sobre os de produção (no cron, mantida a remoção do passo de responsabilização feita lá; `instalar.sql` inteiro), CRLF preservado, cópia em cópia de segurança privada; 077 aplicada. A primeira carga passou de 15 min e foi interrompida sem gravar: o nome da ALERJ resolve para dois IPv4 e um (177.222.182.15) não responde, e o urllib esperava os 120 s no morto a cada pedido. Corrigido em `4fbf09e` (timeout de 15 s nos dois coletores da ALERJ; antes a nota dizia IPv6, o que estava errado). Carga em 191 s: 48 lidos, 22 PJ, 26 PF descartados, 0 inválidos, 11 tipos; tabela com 22 linhas, **0 documentos que não têm 14 dígitos**, 21 raízes, 11 vigentes. `Sancionados::cadim`: 7 empresas com contrato no SIGA (R$ 173,6 mi), 1 com sanção que alcança o Estado, 0 com contrato posterior; nenhuma emenda para entidade do CADIM. **Falta:** ler `/painel/sancionados` e uma ficha com sessão (curl do servidor recebe 406 do filtro da hospedagem).
**CADIM nos fatores de sanção (RF-CAD-7), implementado e publicado em 18/12/2026.** Especificação na seção RF-CAD-7 de docs/superpowers/plans/2026-12-18-cadim-alerj.md. Decisão do usuário: suspensão aplicada pela ALERJ não impede contrato com o Executivo; inidoneidade e proibição vigentes viram `sancao_vigente` e entram em `sancionada_na_assinatura`; o resto, `sancao_anterior`; o CADIM também entra em `sucede_sancionada`, `sancoesDe` (a ficha mostra o CADIM na lista comum de sanções e o bloco separado saiu) e no selo. Medição antes de mudar: as 4 raízes do CADIM no score já tinham fator de sanção; nenhum contrato assinado durante inidoneidade ou proibição; 6 contratos de 2013–2014 assinados durante suspensão ficam de fora pela decisão. Commits 1528ea2 a 8ee1da5 (o último põe `cadim-1` na versão do cache, que tinha ficado só no comentário). Manual 1.66. Archify: o Chrome do browser-check não fechava em 1,5 s nesta máquina e a limpeza do perfil não tentava de novo; gerado com uma cópia temporária do archify com espera de 60 s e novas tentativas na limpeza (a saída é a mesma). **Produção (18/12/2026):** merge de três vias em Empresas, Sancionados e a ficha (gerados inteiros), cópia em cópia de segurança privada. Caches de riscos recalculados e comparados com os anteriores: 3.043 empresas e 13.886 contratos com pontos, fatores e textos **idênticos**, como medido. **Falta:** ler a ficha de uma empresa do CADIM com sessão.

**Licitações da ALERJ: coletor de editais (RF-ALI-1 a RF-ALI-6), implementado e publicado em 18/12/2026.** Especificação em `docs/superpowers/plans/2026-12-18-licitacoes-alerj.md`. Feito: migração 079 (`alerj_licitacao`) e `instalar.sql`; `tools/doerj_alerj_licitacoes.py --carregar [--arquivos PASTA] | --ler` (um pedido por modalidade, pausa de 2 s, timeout de 15 s, recusa a carga inteira nos casos da especificação); passo no cron depois dos contratos da ALERJ; `app/AlerjLicitacoes.php`; `/painel/alerj-licitacoes` com menu; manual capítulo 35 (v1.68), fluxo 26 e regras ALI-01..13. Provas: `tests/test_alerj_licitacoes.py` (fixtures fictícias, com carga em banco de teste), `tests/provar_alerj_licitacoes.php`, rotas em `provar_painel_http.php`, `provar_menu_painel.php`, passo no `test_doerj_cron.py`, e a prova nova no `quality.yml`. Teste manual com as 7 páginas reais fora do repositório: 107 distintas (C 20, E 20, L 5, O 2, P 20, R 20, T 20). **Falta:** aplicar a 079, publicar, a primeira carga e conferir a página com sessão; o `doerj_cron.py` de produção difere do repositório, a publicação faz merge. **Produção (18/12/2026):** merge de três vias; no cron, ficou a versão de produção (com a "janela fria" de outra sessão, fora do repositório) mais o passo novo. Cópia em cópia de segurança privada; 079 aplicada. Primeira carga em 23 s: 107 distintas (C 20, E 20, L 5, O 2, P 20, R 20, T 20), 100 com valor, 73 com documento; 5 abertas (R$ 41,5 mi), 103 ativas, 4 suspensas ou canceladas. **Falta:** ler `/painel/alerj-licitacoes` com sessão.

**Contratos da ALERJ na leitura por empresa (RF-ACT-1 a RF-ACT-6), implementado e publicado em 18/12/2026.** Especificação em `docs/superpowers/plans/2026-12-18-contratos-alerj.md`. Feito: migração 078 (`alerj_contrato`) e `instalar.sql`; `tools/doerj_alerj_contratos.py --carregar [--arquivos PASTA] | --ler` (pausa de 2 s, timeout de 15 s, recusa a carga inteira nos casos da especificação, documento que não é CNPJ válido descartado sem rastro); passo no cron depois do CADIM; CNPJs na exportação do `doerj_vinculos.py`; `app/AlerjContratos.php`; `Empresas::riscosSeEmCache` e `Interno::doCache` (leitura do cache sem calcular); `/painel/alerj-contratos` com menu e bloco na etapa 03 da ficha (a ficha abre para empresa só nos contratos da ALERJ, para o link da lista não dar 404); manual capítulo 34 (v1.67), fluxo 25 e regras ACT-01..12. Provas: `tests/test_alerj_contratos.py` (17, fixtures fictícias, com carga em banco de teste), `tests/provar_alerj_contratos.php` (22), rotas em `provar_painel_http.php`, `provar_menu_painel.php`. Teste manual com as 3 páginas reais fora do repositório: 56 lidos, 55 válidos, 1 descartado. **Falta:** aplicar a 078, publicar, a primeira carga em produção (56 lidos, 55 gravados, 40 raízes) e conferir o resumo da lista contra a medição de 18/12/2026 (26 com SIGA, 5 com sanção); contratos encerrados e datas por LAI (RF-ACT-7). **Produção (18/12/2026):** merge de três vias; em `Interno.php` e no cron, produção já tinha a "janela fria" de outra sessão (marcador `aquecendo`, `lerCache`), ainda fora do repositório: ficou a versão de produção mais o `doCache` e o passo novo. Cópia em cópia de segurança privada; 078 aplicada. Primeira carga em 6 s: 56 lidos, 55 gravados, 1 descartado, 40 raízes, 0 documentos fora de 14 dígitos, R$ 123,8 mi. `AlerjContratos::lista`: 25 raízes com contrato válido no SIGA (R$ 1,73 bi; a medição contava 26 porque incluía uma raiz só com contrato cancelado), 5 com sanção, 13 com vínculo, score 3 médio e 9 baixo (lido do cache). **Falta:** ler `/painel/alerj-contratos` e uma ficha com sessão.


## Atualização semanal dos benefícios — 16/12/2026

Em 16/12/2026, a execução pelo agendador da SEFAZ gravou 2.266 benefícios e retornou 0. A CODIN gravou 1.260 linhas pelo mesmo comando do cron, com 724 ligações. Verificação antes dessas cargas: 22.811 cadastros, 49.868 sócios, 6.977 vínculos, 11.551 detalhes e 1.706 de 1.706 raízes da SEFAZ com cadastro. A consulta listou a edição 2026-12 da Receita. Carga da linha do tempo em preparação com uma união de 24.006 CNPJs.

A rotina semanal da linha do tempo só substitui o histórico após baixar todos os lotes e tabelas auxiliares da competência. A confirmação local da carga só é gravada depois do retorno bem-sucedido do servidor.

Linha do tempo 2026-12 pendente. O catálogo da Receita listou os 30 ZIPs. A primeira tentativa parou na transferência do primeiro lote. A execução seguinte pelo Agendador parou no SSH do exportador. Uma nova tentativa local usa a lista validada de 24.006 CNPJs. O histórico em produção segue na edição carregada anteriormente e o próximo disparo regular está marcado para 20/12 às 3h.

Calibragem de sinais (`regras-fp-22`, 17/12/2026): consorcio nao e rede, eventos climaticos nao e evento, quantidade 1 fora da mediana, SIGA x PNCP com o total e o Diario; falta recalcular os caches em producao.

## Chave de contrato qualificada pela raiz (A9) — 17/12/2026

Feito: em `Empresas::riscosContratos`, todo item (fila, contexto e só-SIGA) ganha `chave` = base#raiz e `chave_contrato` = base (`chaveContratoPainel`, `chaveBaseContrato`, `raizDaChaveContrato`); a revisão é lida pela chave qualificada; o cache de riscos sobe para `chave-contrato-1` e o do mapa para `mapa-2`. `/painel/contrato` busca a chave exata e, para link antigo, a página de escolha quando a base tem mais de um fornecedor. `pn_historico_contrato` e `historicoContrato` usam `Empresas::instrumentosDoContrato` (instrumentos do fornecedor; sem fornecedor identificado fica). Migrador `tools/migrar_chave_contrato.php`. Regra CON-37 nos fluxos, RF-CTR-1, AD-CHV-1, A9 corrigido em `docs/falsos-positivos.md`, manual 1.61.

Provas locais (DOERJ_PORT=3307): ver o relatório do commit; `provar_contratacoes.php` e `provar_painel_http.php` com as provas novas de A9 e do migrador.

Publicado em produção em 17/12/2026 (patch sobre os arquivos de produção, cópia em cópia de segurança privada; cache recalculado com `tools/aquecer_interno.php`): chaves repetidas entre raízes de 132 para 0, contexto de 15.471 para 15.946 itens (os que eram sobrescritos), fila igual (13.873). O plano do migrador não achou nada a migrar (0 revisões de contrato em produção). Página pública `/contratos` (17/12/2026, RF-CTR-2): `Contratacoes::contratos` separa por fornecedor a chave com 2+ raízes de CNPJ (`base#raiz`, aditivo sem fornecedor em todos); medido antes em produção: 943 de 106.799 grupos misturavam fornecedores. Publicado em produção em 17/12/2026 (arquivo inteiro: o de produção era igual à base; cópia em cópia de segurança privada); conferido pelo HTML cru de `doerj.rio/contratos` (200, 6 s, 20 linhas) e da busca pela ata 194/2025 (os três fornecedores em linhas separadas). `chaveGrupo`/`agruparContratos` não mudaram (o painel e Prazos os usam). O pacote de IA aceita a chave antiga quando só um fornecedor a tem e recusa, com aviso, quando há vários. `/prazos` (17/12/2026, RF-CTR-2): o do painel (`Prazos::calcular`) usa `Contratacoes::agruparPorFornecedor` (cache com sufixo `-a9`); o público (`Interno::prazos`), que guarda o último prazo de cada processo, guarda o último de cada fornecedor quando o processo tem 2+ raízes, e o instrumento sem fornecedor vale para os que ainda não têm um mais novo. Publicado em produção em 17/12/2026 (cópia em cópia de segurança privada): `/prazos` público 200 em 3 s, com 772 prazos a mais (377 processos de ata agora mostram cada fornecedor) entre um ano atrás e dois à frente; painel com 517 contratos separados por fornecedor em todas as pastas e 18 no sistema SECTI, recálculo de 10 s e pico de 424 MB. Pré-existente e fora disto: `provar_painel_http` falha em "cobertura TCE-RJ: última tentativa".

## Busca sem ordenar em disco (RNF-14) — 17/12/2026

**Problema.** O log de produção tinha 66 erros `Error writing file '/var/mysqltmp/...' (Errcode: 28 - No space left on device)`, todos em `Acervo::buscar`, na consulta da página. Medido em produção (MySQL 5.7.44, `sort_buffer_size` 256 KB): a página 1 ordena na memória, mas da página 2 em diante a ordem padrão (`data_pub DESC, numero DESC, id ASC`) ordenava os 897 mil atos em arquivo temporário (973 passadas de ordenação) e falhava. Quem pedia as páginas fundas (44 mil) era o robô `meta-externalagent`, que ignora o `robots.txt` (`Disallow: /`).

**Feito.** Desempate por `id` na mesma direção da ordem (`Acervo::ordem`), índice `ix_data_numero (data_pub, numero)` (migração 074, online) e limite de 500 páginas (`Acervo::MAX_PAGINAS`; `/busca` além disso dá 404 com a explicação; a lista avisa quando há mais resultados). Teste em `provar_pessoal.php`.

**Publicado em 17/12/2026.** Código em produção (cópia em cópia de segurança privada) e 074 aplicada (7 s, online). EXPLAIN da página 2: `ix_data_numero`, `Using index`, sem filesort, nas duas direções. Medido: páginas 100, 250 e 500 em 0,07 s cada, sem passada de ordenação em disco (antes: 973 passadas e erro); `/busca?pagina=500` 200, `?pagina=44799` 404. **Robô bloqueado (17/12/2026).** `public/.htaccess` responde 403 ao `meta-externalagent` em tudo, menos no `robots.txt` (cópia do anterior em cópia de segurança privada). Conferido em produção: robô 403 na busca e em lupalegal.rio, 200 no robots.txt; navegador 200 na busca, na home e em lupalegal.rio. **Índices das outras ordens (18/12/2026, migração 076; criada como 075 e renumerada porque a 075 é a das emendas).** Coluna gerada virtual `especie` = COALESCE(tipo, rotulo) e índices `ix_especie (especie, numero, data_pub)`, `ix_orgao_data` e `ix_status_data` (saem `ix_tipo` e `ix_status`, prefixos dos novos); nas ordens Espécie, Órgão e Status a data desempata na mesma direção. Aplicada em produção (130 s, online): as quatro ordens nas duas direções usam o índice (`Using index`), sem passada de ordenação em disco, página 500 em até 0,03 s; `/busca` nas oito combinações, página 2, 200 com 20 linhas (cópia do Acervo.php anterior em cópia de segurança privada). Efeito colateral: `Acervo::ato` (SELECT a.*) passa a trazer o campo `especie`, também na API de um ato.

## Atos de órgãos diferentes colados na mesma matéria — 18/12/2026

**Problema.** Na conferência dos dossiês apareceu um falso indício: uma empresa parecia citada numa sindicância de
um órgão, mas o trecho era de uma portaria de designação de gestores e fiscais de outro órgão, publicada na mesma
página. Dois casos de produção, reproduzidos com os PDFs baixados da origem (200, `application/pdf`, assinatura `%PDF`):

1. **Tabela de três colunas partida em células.** Os atos do órgão A ocupam as colunas 0 e 1; um ato do órgão B
   começa na coluna 2, tem uma tabela de gestores e fiscais que **corta as três colunas** e termina embaixo, nas
   colunas 0 e 1. O PDF parte a tabela numa caixa por célula, e nenhuma delas sozinha é "largura total". Lida por
   coluna, a coluna 0 levava o cabeçalho da tabela e a primeira célula (com o nome da contratada) para dentro do ato
   de A; o `Id:` de B, na coluna 1, fechava a matéria de A; e o ato de B saía grudado no seguinte, de outro órgão.
   Por isso o ato de B não existia como ato próprio no acervo.
2. **Fecho de matéria larga.** A matéria larga do órgão C (tabela e artigos na largura da página) era reconhecida,
   mas o fecho dela — a assinatura centralizada numa faixa de uma coluna só e o `Id:` sozinho — era lido como coluna
   comum. O texto de C seguia para dentro do primeiro ato do órgão D na coluna 0 e fechava com o `Id:` dele.

**Causa.** Uma só: `ordenar` (em `tools/doerj_extrair.py`, chamada por `blocos_da_pagina`, que todo caminho usa —
`extrair`, `doerj_recarga.py`, `doerj_pessoal.py`, `doerj_leis_acervo.py`) só reconhecia matéria larga quando um bloco
sozinho atravessava as duas divisas de coluna, e não tratava o fecho centralizado.

**Feito.** `larga_em_celulas`: uma faixa é larga também quando células da mesma linha (topo alinhado em 1 pt) encostam
umas nas outras (vão de até 15 pt) e, juntas, cruzam as duas divisas. As duas condições vieram de falsos positivos
medidos na mesma edição: matéria em duas colunas largas cruza as duas divisas sem topo alinhado; dois decretos lado a
lado têm títulos na mesma altura com 140 pt de vão. Em `ordenar`, a faixa de uma coluna só logo depois de uma faixa
larga, seguida de faixa só com `Id:`, também é dela. Casos sintéticos no `--autoteste` (que roda no `quality.yml`),
sem nome real; o teste novo falha com a lógica antiga.

**Provas (18/12/2026).** Reextração local dos dois casos: o ato de B sai como matéria própria, com o `Id:` dele, e os
atos de A ficam juntos; a matéria de C termina no próprio anexo e o ato de D sai sozinho. Comparação entre o extrator
anterior e o novo em 11 edições (2011, 2014, 2016, 2018, 2020, 2022, 2023, 2024, 2025 e duas de 2026): nenhuma
matéria perdida; uma recuperada (anexo que vivia dentro de um decreto de nomeação); 13 matérias com texto diferente,
conferidas: corrigem mistura ou ordem (também uma matéria que tinha 23 caracteres e um edital com o início de outro
edital dentro).

**Resíduos conhecidos, não corrigidos.** Em páginas de diagramação irregular ainda há órgão A dentro de matéria do
órgão B (a data e a assinatura de uma portaria presas a uma resolução conjunta; uma deliberação dentro de uma
resolução de outro órgão). Uma versão mais solta da regra corrigia os dois, mas quebrava as duas colunas largas e os
decretos lado a lado; ficou a estrita.

**Medição no acervo (produção, só leitura, 18/12/2026, 897.963 atos com corpo).** Varredura de `atos` × `ato_corpo`
por script com transação somente leitura (~2 min). Sinais:

| Sinal | O que é | Atos | Leitura da amostra |
|---|---|---:|---|
| B | dois atos com título de autoridade próprio ("ATO DO <cargo>") e siglas sem termo em comum | 2.534 | quase sempre mistura real (órgão A dentro de matéria do órgão B); 419 têm resolução conjunta num dos lados, a descontar |
| A | duas secretarias diferentes como cabeçalho de seção | 2.279 | mistura real em boa parte, concentrada em 2008–2014 |
| E | dois blocos "órgão + ATO/DESPACHO" com órgãos diferentes | 23.663 | ruidoso: conta subunidades do mesmo órgão; contém misturas reais (pega o caso 2) |
| D | cargo da assinatura não bate com o título do ato | 8.444 | ruidoso (resolução conjunta, plural); pega o caso 1 |
| C | "Secretário de Estado de X" assina ato da secretaria Y | 2.701 | ruidoso (secretário-chefe assinando por outra pasta) |

Algum sinal: 34.857 atos (3,9%), em 4.495 datas; dois ou mais sinais: 4.039. **Estimativa defensável de atos
misturados: entre ~2.100 (B sem resolução conjunta) e ~4.000 (dois ou mais sinais).** Por ano, B cai de 290–410 por ano
em 2010–2013 para 20–60 em 2015–2023 e sobe para 99 (2024) e 79 (2025). Nas edições de 2008 a 2014 há outro padrão,
que esta correção não trata: blocos inteiros de várias entidades dentro de uma matéria só.

**Reprocessamento.** `doerj_recarga.py` atualiza o ato pela dupla `edicao_id` + `id_ioerj` e mantém o `id`.
Consequência: quando a correção move um texto para outro `id_ioerj` (caso 1), o endereço antigo, que tem tipo e
número no nome, passa a mostrar o outro ato; o tipo e o número na tabela ficam certos. A última recarga (216 edições)
levou 35 min, ~10 s por edição com os derivados. Acervo inteiro (5.310 edições): ~15 h. Só as datas com algum sinal
desde 2015 (2.854): ~8 h. Os derivados que leem o texto (relações, contratações, acordos, entidade do cargo, prazos)
são refeitos pela própria recarga, mês a mês.

**Publicado e recarga iniciada (18/12/2026, decisão do usuário: só datas com sinal).** `tools/doerj_extrair.py` copiado
para produção (cópia do anterior em backup; autoteste OK no servidor). Das 2.902 datas com edição desde 2015, 2.854 têm
algum sinal: filtrar não economiza, e a recarga só aceita intervalo, então rodou o intervalo contínuo de 2015-01-01 a
2026-12-17 (3.585 edições, ~10 h). No teste de um dia, o caso 1 saiu dos sinais de mistura (os nomes dos endereços
ficam velhos, como previsto). **Falta:** conferir o fim da recarga, o caso 2 e a nova medição dos sinais de 2015 em
diante.

**Conferência da recarga (19/12/2026, só leitura).** A recarga **não terminou**: parou em 18/12 às 14h32, 46 min
depois de começar, com o estado em `ultimo_dia` 2016-02-10 (274 PDFs). Em 2016-02-11 o caderno "Parte IB (Tribunal
de Contas)" veio como `text/html` de 57 bytes em vez de PDF; `doerj_download.py` saiu com código 1 (a Parte I foi
baixada) e `doerj_recarga.py` abortou, porque `rodar()` chama `subprocess.run(..., check=True)` e qualquer falha de
caderno derruba a recarga inteira. Só 2015-01-01 a 2016-02-10 foram reprocessados; o caso 2 (2024) não foi alcançado
e não foi conferido. Medição de novo em 19/12 (`medicao4.txt`): B=2.531, A=2.279, E=23.647, D=8.456, C=2.701,
algum=34.852 (antes 2.534, 2.279, 23.663, 8.444, 2.701, 34.857). B por ano, 2015 a 2026: 30, 27, 20, 23, 39, 30, 48,
57, 64, 99, 77, 59 (antes 31, 27, 20, 23, 39, 30, 48, 57, 64, 99, 79, 59): o trecho reprocessado quase não mudou o
sinal B, e as pequenas diferenças em 2025 e em D/E vêm da carga diária, não da recarga. **Falta:** decidir como a
recarga trata falha de um caderno que não é o do Poder Executivo (seguir e registrar, em vez de abortar) e retomá-la
de 2016-02-11.

**Correção da recarga publicada em produção em 19/12/2026, sem execução real da recarga.** O commit documental `ca5be26` foi
incorporado como `96ac5ea`. `tools/doerj_download.py` passou a devolver 0 sem falhas, 1 para falha na Parte I ou na
listagem e 2 para falhas exclusivamente auxiliares. `tools/doerj_recarga.py` tolera somente a saída 2 e apenas quando
`pdfs_da_janela` confirma Parte I disponível. Nesse caso, o dia segue e o estado grava `incidentes` (dia, etapa, saída
e detalhe), preservados na retomada. Saída 1, código desconhecido ou ausência de Parte I continuam abortando; uma Parte
I válida não esconde a falha de outra. O cron diário não mudou e continua rejeitando qualquer código diferente de zero.

A regressão `tests/test_doerj_recarga.py` foi escrita antes da correção e reproduziu a parada de 11/02/2016. Na versão
final local, 7 testes cobrem o caso auxiliar e o dia seguinte, a retomada dos incidentes, a ausência de Parte I, uma
Parte I inválida ao lado de outra válida, dia sem edição, os códigos 1/2 do downloader e o entrypoint real em
subprocesso (sucesso, auxiliar, principal e listagem). Outra regressão prova que o cron continua abortando com saída 2.
Passaram **30 testes de recarga/cron (1 ignorado)**, os autotestes de download e recarga e **2 testes de integração**
no MySQL descartável.
A correção foi versionada em `069ab12`. Depois do commit, archify e auditoria foram regenerados sem contornar a trava de
rastreabilidade e versionados em `b38d6cf`: 34 documentos e 88 desenhos, ambos os `--verificar` verdes. A suíte completa
final passou com **714 testes, 1 ignorado e nenhuma falha**. Também passaram 13 testes do modelo retroativo, os seis
autotestes Python, LGPD, vocabulário, 45 pares de contraste do portal e 68 do painel, textos PHP, menu, fluxos, PLOA,
auditoria e os 2 testes de integração da recarga. Log: `working files/reconciliacao-local/unittest-recarga-final.log`.

O relatório `docs/revisao-recarga-historica.md` reúne o diff, as provas, os limites e as perguntas para revisão
independente pelo Claude, com pareceres complementares recomendados de Codex e DeepSeek. O arquivo
O consolidado das sessões foi lido: é um consolidado anterior, confirma o diagnóstico, mas não analisa a
correção e não constitui aprovação. A revisão externa permanece pendente.

A branch foi enviada ao GitHub e o workflow `Qualidade` `50502560521` passou em Linux/Python 3.9. Antes do deploy, os
hashes remotos dos dois scripts eram idênticos ao pai de `069ab12`; não havia divergência a mesclar. O backup
cópia de segurança privada guarda os dois scripts anteriores e o estado histórico. O envio foi
seletivo: somente `tools/doerj_download.py` e `tools/doerj_recarga.py`, com hashes iguais aos blobs do commit e sem
`artigos/`, dados locais ou migração. No servidor Python 3.9.25, os dois autotestes e o ensaio de 11–12/02/2016 passaram;
o estado histórico manteve o mesmo hash. `doerj.rio/` e `lupalegal.rio/` responderam 200 e `/painel/` sem sessão, 403.
**Falta:** revisão externa, autorização e execução da janela real mínima, conferência do caso de 2024, retomada completa
e avaliação dos incidentes. Nenhuma recarga real foi executada nesta publicação.

**Validações reais isoladas e correção do caso 2, 19/12/2026.** O arnês não rastreado
`working files/recarga-validacao-20261219/validar_janela_real.py` cria todas as migrações num MySQL local descartável,
baixa em diretório isolado, executa `Recarga.tudo()`, confere edições, atos, corpos e estado e remove o banco. Não lê a
configuração nem acessa o banco de produção. Em 11–12/02/2016 passaram 2 PDFs principais, 229 matérias/corpos e o incidente
da Parte IB de 11/02; em 15/01/2024 passaram as duas Partes I, 240 matérias/corpos e sequências 1 e 2 distintas.

O caso 2 real foi localizado em **23/05/2024**, não presumido como 15/01. Antes do novo ajuste, o extrator ainda misturava
a Resolução SETD 42 com a Resolução SEIOP 651: a recarga terminava, mas o conteúdo continuava errado. A página 31 tem uma
matéria que termina na terceira coluna e duas novas rodadas abaixo; a ordenação única por coluna antecipava o começo da
matéria seguinte. Foi escrita primeiro uma regressão sintética, que falhou com a ordem antiga. A correção em
`ordenar_por_colunas` só preserva a ordem do PDF no sufixo quando há conteúdo novo abaixo do marcador da terceira coluna
**e** outro `Id:` nas colunas anteriores; o prefixo e as demais páginas continuam geométricos.

No PDF real corrigido, SETD 42 fica em `2567912` (125.884 caracteres), SEIOP 651 em `2568101` (2.853) e Portaria EMOP
1.220 em `2567946` (1.317), sem texto das outras. Os **241 IDs permanecem, nenhum some e só os dois textos do caso mudam**
nessa edição. Na comparação de 15/01/2024, os 240 IDs permanecem; cinco textos mudam em páginas com o mesmo padrão, sem
perda de matérias. A recarga descartável final de 23/05 confirmou 241 atos/corpos e as três separações no banco. As janelas
de 2016 e 15/01/2024 foram repetidas depois do ajuste e continuaram íntegras. Suíte: **714 testes, 1 ignorado, OK**;
13 testes do modelo retroativo e sete autotestes Python também verdes. **Falta:** CI e deploy seletivo do extrator; a
recarga histórica completa continua não autorizada e não foi executada.

O caso original da correção anterior foi identificado nos comentários de produção como **27/11/2024**, página 29. Esses
comentários remotos, sem mudança de lógica, foram preservados no pacote. A recarga descartável desse dia confirmou
**236 matérias/corpos**: Portaria GSI/DGAF 18 em `2610099` (7.002 caracteres), Resolução SEIOP 806 em `2610170` (2.984)
e o ato de Transformação Digital em `2610228` (661), sem mistura entre eles. A produção ainda tem os textos antigos e não
foi alterada. O CI `Qualidade` `50522859139` passou para o pacote `8360124`; a confirmação de 27/11 foi acrescentada depois,
sem alterar a lógica já testada.

## Desempenho do painel: correções 1 a 4 — 18/12/2026

Diagnóstico medido em produção, só leitura, com cache quente. TTFB das telas: ficha da empresa 5,3 a 9,9 s, lista de
contratos 5,9 s, lista de empresas 4,3 s, ficha do contrato 2,9 a 3,4 s, visão geral 1,6 s, mapa 20 ms. A rede, o TLS
(8 ms) e a interface não são a causa: a entrada em PHP sem banco responde em 25 ms. Aplicadas as correções 1 a 4, sem
mudar resultado, pontuação nem regra (decisão do usuário):

| correção | antes (produção) | depois (produção, só a peça) |
|---|---:|---:|
| 1. memo de `Empresas::pastaReconhecida` por slug (131 distintos) | laço de contratos 4.205 ms; de empresas 2.904 ms | 30 ms; 32 ms |
| 2. `TomadasContas::porRaiz` em cache, aquecido no cron | 2,3 a 5,0 s por ficha de empresa | 0,5 ms (85 KB, 380 raízes) |
| 3. índice `(tipo, numero)` em `contratacao_instrumento` (migração 078) | 1,4 a 1,7 s por ficha de contrato (type=ALL, 122 mil linhas) | não medido: a migração não foi aplicada em produção |
| 4. linhas de `gruposPastas` em cache, versão = COUNT/MAX(id) de contratacao_empresa | 511 ms em toda tela | 11 ms (versão) + 1 ms (leitura) |

Projeção por subtração, não medida de ponta a ponta: contratos ~1,2 s, empresas ~0,9 s, ficha da empresa ~2,5 a 4,4 s
(ainda pesam `Empresas::SQL` 0,75 s e os itens do SIGA 0,42 s), ficha do contrato ~0,8 a 1,3 s, visão geral ~1,1 s.
Na cópia local, com o banco de teste pequeno, antes e depois ficam abaixo de 130 ms e não se distinguem. A equivalência
está em `tests/provar_desempenho_painel.php`: memo igual ao recálculo, cache igual ao cálculo direto e cache que acompanha
a tabela.

**Publicado (18/12/2026).** Correções 1 a 4 às 14:50 e a 078 aplicada em 1,7 s; o EXPLAIN passou de type=ALL a ref
(1 linha). Correções 5 e 6 às 19:07. O `app/Empresas.php` de produção tem mudanças próprias (CNPJ alfanumérico; o CADIM, que
outra sessão publicou às 19:02). Por isso ele foi mesclado em três vias (produção, base, branch), sem perder nada. O
`tools/doerj_cron.py` de produção não tem os passos de lances do SIGA e de responsabilização, que o repositório tem: lá
entrou só o marcador. Os derivados da auditoria (`app/dados/auditoria`) não foram publicados, porque saem do código da
branch, que não tem as mudanças próprias de produção. Os backups ficam em cópia de segurança privada e
outra cópia privada.

Medido em produção com cache quente: TTFB do servidor, mesmo instrumento e mesmo método do diagnóstico.

| tela | antes | depois de 1 a 4 | depois de 5 e 6 |
|---|---:|---:|---:|
| lista de contratos | 5,9 s | 0,85 s | 0,62 s |
| lista de empresas | 4,3 s | 0,60 s | 0,59 s |
| ficha da empresa | 5,3 a 9,9 s | 1,1 s | 1,04 s |
| ficha do contrato | 2,9 a 3,4 s | 1,1 s | 0,55 a 0,65 s |
| visão geral | 1,6 s | 0,85 s | 0,60 a 0,74 s |
| mapa | 20 ms | 15 a 20 ms | 14 a 17 ms |

A correção 6 tirou as leituras repetidas: na ficha do contrato, a leitura de cache caiu de 650 ms (três vezes 36 MB) para 175 ms. A 5
só aparece na próxima carga diária. Revisão: o marcador vale só para pedido web; o cron e o aquecimento (CLI) calculam
sempre, para nenhum cache novo ser montado sobre um intermediário velho.

**Visto na publicação.** Uma publicação que muda `versaoRiscos` ou `Leitura::versao` fora do cron (o CADIM às 19:02) deixa os
caches frios até alguém visitar. Foi o que aconteceu: um visitante recalculou o `riscos` às 19:07, e `leitura` (41 s) e
`eventos` ficaram frios até o aquecimento manual. A trava evita cálculo em dobro, mas quem publica código que muda versão
tem de rodar `tools/aquecer_interno.php` e `tools/aquecer_alertas.php <lista>` logo depois.

**Falta:** conferir em 21/12, depois do cron das 09:15, que o painel serve o cache anterior durante a carga (nenhum
`interno-riscos*` criado por visitante entre a carga e o aquecimento) e que o marcador some no fim. Integrar a branch na
`main` depois da sessão de redesign. Na ficha da empresa ainda pesam `Empresas::SQL` (0,75 s) e os itens do SIGA (0,42 s).

**Redesign do painel e etiquetas dos desenhos, publicados em 18/12/2026 às 20:59.** Redesign (respiro, linha de 72 caracteres, caixa de frase, cor de orientação, índice das etapas; manual 1.65 a 1.73) e etiquetas que se explicam (regra Self-Explaining Label no DESIGN.md; grafo da empresa, mapa, radar de órgãos e fluxos; manual 1.74). Junção no `main` em `b138e10`: `provar_painel_http` 353 ok, pytest 690, desempenho 27, contraste, fluxos, archify e auditoria em dia. Produção por junção de três vias por arquivo (base `6c5bb5a`, produção, `main`), 22 arquivos de `app/` e `public/`, sem a auditoria. Mantido da produção: o link de volta simples da ficha da empresa e os capítulos 34 e 35 do manual (contratos e licitações da ALERJ), que não estão no `main`. CRLF de `boletim.php`, `contrato.php` e `sancionados.php` preservado. md5 conferido antes e depois; cópia em cópia de segurança privada. Nenhuma versão de cache mudou, então nada a aquecer. **Falta:** ler com sessão a ficha da empresa (grafo), o mapa, a pasta (radar) e os Fluxos; o item do código `BEN-DOA-01` com nome legível vai junto quando a branch `feat/t26-beneficio-doacao` entrar no `main`.

**Grafo da empresa: órgãos e sanções em coluna, publicado em 19/12/2026 às 00:21.** Visto em produção, numa ficha com muitos órgãos e sanções: os nós perto do eixo vertical ficavam lado a lado, os rótulos de duas linhas se cobriam e duas pastas apareciam como "SES". Correção (`e8ef338`, `11ca5e1`): `pn_grafo_coluna` põe órgãos à direita e sanções à esquerda em faixas de altura iguais; a segunda linha dos rótulos usa `.g-rot--sub` (12,5 px, `--apoio`); sigla repetida vira o nome sem "Secretaria de Estado de". Provas: `provar_painel_http` 354 ok (uma nova, para a coluna), pytest 690, fluxos, archify e auditoria em dia; conferido no navegador local com 8 órgãos e 8 sanções fictícios. Produção: só `_grafo.php` e `painel.css`, por junção de três vias (o `painel.css` já tinha as mudanças da transição; a única diferença foi a regra nova), md5 conferido antes e depois, cópia em cópia de segurança privada. Manual sem mudança de texto (continua certo); a versão não subiu porque o manual está dividido entre produção (1.79), `main` (1.74) e o checkout principal. **Falta:** ver a ficha com sessão em produção.

## Extrator: edição extra sem nenhum `Id:` — 21/12/2026

**Só neste branch (`fix/extrator-edicao-sem-id`), não publicado.** Edição que não imprime `Id:` e só traz atos sem número
(nomeação, despacho, extrato) saía com zero matérias e código 0; a recarga dava o dia por feito sem gravar a edição.
`materias_por_rotulo()` passa a abrir uma matéria por órgão e rótulo em caixa alta. Só age quando nenhuma matéria foi
fechada, não há ato numerado e não existe `Id:` em forma alguma; página só de anúncio fica de fora, com aviso.

- **Provas:** autoteste novo, que falhava antes; em 5.326 edições locais, 4 não têm `Id:` e só mudam as 2 que saíam vazias
  (5 matérias e 1); 670 edições (109.663 matérias) comparadas por inteiro com o extrator anterior, sem outra mudança depois
  de restringir a regra; `Recarga.um_dia` em banco descartável grava as duas, e repetir não altera nada.
- **Limite:** a separação é inferida pelo rótulo; vários atos sob o mesmo rótulo ficam numa matéria só.
- **Continua aberto:** edição que rende zero matérias ainda sai com código 0. E, de 2008 a 2014, cerca de 31% dos `Id:`
  (amostra de 1 em 8 edições) vêm seguidos de "A faturar por empenho" e não fecham a matéria: causa provável dos blocos de
  várias entidades nesse período. Não corrigido aqui.
## Metodologia dos gabaritos (22/12/2026)

`docs/indicios/gabaritos-metodologia.md` define como medir se o sistema teria mostrado, com dado público anterior, um fato
documentado depois por órgão de controle. `tools/medir_gabaritos.py` valida o arquivo privado de casos e imprime só agregados;
27 provas com casos inventados, no CI. Alegação, decisão e controle têm contas separadas; caso que inspirou sinal não valida; menos
de 5 grupos não gera taxa. **Falta:** preencher casos reais, com alguém que abra cada documento de origem. Nenhum foi medido.
Não muda score, fila, banco nem tela.

## Gabaritos: falha demonstrada separada de inconclusivo (22/12/2026)

`tools/medir_gabaritos.py` passa a contar só o que foi demonstrado. Acerto e falha exigem a mesma prova: disponibilidade na data
(`prova_disponibilidade`) e detector reproduzido no corte (`reproducao`). Dado fora do acervo, posterior ou sem prova sai do denominador e
aparece em `fora_da_conta`; antes, `fora_do_acervo` e `so_depois` contavam contra a ferramenta e "dado sem sinal" não exigia prova.
Alegação deixa de gerar taxa. O mínimo de 5 grupos continua, e inconclusivo não o completa. Arquivo no formato anterior é recusado.

- **Lacunas de ingestão:** o portal de compras reescreve o arquivo de contratos no lugar. Numa cópia pública de 23/06/2022, 2.342 dos 4.155
  contratos de 2022 estavam sem valor; 2.244 deles têm valor hoje. Sem cópias datadas, sinal que depende de valor não é reproduzível no passado.
  A sessão pública do pregão (diligências, recursos e decisões, com hora) não é coletada.
- **Revisão humana:** roteiro e ficha em `docs/indicios/gabaritos-revisao-humana.md`. Nenhum caso foi conferido por pessoa.
- **Foto datada do SIGA, teste isolado:** `tools/siga_foto.py`, sem banco, rede ou cron. Com as extrações de 25/11 e 22/12, a concentração não mudou, salvo a
  grafia de uma unidade. Contra uma cópia de 2022, as ocorrências daquele ano são 16 na época e 14 hoje, com 8 iguais. Ver `docs/indicios/siga-foto-datada.md`.
- **Primeira captura real e detector de verdade (22/12, noite):** em bancos descartáveis, a foto deu os mesmos 189 sinais de concentração e 114 de escalada do arquivo do
  dia. Fracionamento e fornecedor heterogêneo leem o objeto, que a foto não guarda: não mensuráveis por ela. Prova em `tests/provar_siga_foto.py`, também no CI.
- **Valor pago do SIGA parado na fonte:** em branco em todo contrato datado depois de 06/09/2023, no arquivo e na página do Estado. O fator `pago_acima` não alcança esses
  contratos. Score sem mudança. Ver `docs/indicios/siga-valor-pago.md`.
- **Segunda captura (23/12):** edição nova na fonte, com 24 contratos a mais e 71 alterados. Mesmas empresas nos dois sinais; em 5 concentrações mudou o total ou o
  percentual. Valor pago segue sem mudança. São 2 de 5.
- **Terceira captura (24/12):** edição nova na fonte, com 79 contratos a mais, 1 a menos (compatível com recadastro sob outro código) e 54 alterados. Mesmas empresas nos
  dois sinais; em 3 concentrações mudou o total ou o percentual. Valor pago segue sem mudança. Medido em memória, sem banco. São 3 de 5.
- **Falta:** mais dois dias de captura à mão, decidir a rotina e a coleta da sessão do pregão, decidir o aviso do valor pago na ficha e conferir casos com uma pessoa.
  Nenhum grupo foi medido.

## Conferência da Receita e atualização semanal — 22/12/2026

Auditoria somente leitura em 22/12/2026: a carga de 20/12 gravou 138.313 eventos em 23.173 raízes, dos quais 57.640 da edição 2026-12. O cadastro ativo segue em 2026-10. A execução semanal da CODIN de 20/12 falhou antes da coleta: com PATH restrito foi selecionado PHP CGI. Provar a correção pelo ponto de entrada semanal em banco de teste e confirmar a suíte no CI. Sem deploy nesta frente.

O Chromium Headless Shell exigido pelo Playwright estava ausente na máquina da coleta. Foi reinstalado sem remover outras versões, e uma nova execução da SEFAZ gravou e leu 2.289 registros brutos em arquivo temporário. Nenhum arquivo foi enviado ao servidor. O CI 51100585854 passou, inclusive as duas provas CLI com MySQL. O PR #10 aguarda publicação autorizada. A linha do tempo de dezembro já foi carregada em 20/12 e dispensa nova carga.

## Nome partido em lista larga — 24/12/2026 (extrator publicado; acervo a reprocessar)

A recarga histórica parou em 31/01/2023: a conferência do mês reprovou. Quando o nome ocupa duas ou três linhas da tabela, o extrator lia por
altura e punha as notas no meio do nome. As palavras continuavam no texto, mas a busca do site, que procura a sequência, deixava de achar.

- **Correção:** `fechar_celulas` devolve a segunda linha à célula dela, depois do último pedaço do nome. Quem diz onde a célula termina são os fios
  desenhados na tabela. Sem fio, só une em lista de inscrição e sem dúvida. `unir_vizinhos` junta o nome às notas que vieram em outro bloco, só
  depois de ordenar e só entre vizinhos.
- **Prova no PDF oficial de 05/01/2023** (32.022 linhas, leitor por posição que não usa o extrator): nome e notas na mesma linha em 99,87%, contra
  4,86%. Nenhuma pessoa com nome ou nota de outra. 14 pessoas seguem com as notas soltas, como hoje.
- **Busca exata, 05/01/2023:** de 33.892 nomes da lista, 11.933 eram achados antes da recarga, 4.356 hoje e 31.797 com a correção; 50 (0,15%) deixam
  de ser.
- **A revisão achou erro na primeira versão, antes de publicar.** Em 12/04/2022, 100 linhas ficavam com o resto do nome antes da última palavra, um
  nome que não existe. As medidas anteriores não viam a ordem. Num quadro de 2015, o resto de um rótulo ia para o rótulo vizinho. Os dois casos têm
  teste, e a conferência passou a ser célula a célula.
- **Censo das tabelas em 96 edições sorteadas de 2015 a 2026** (533 páginas, células achadas por outro método): em 9.684 linhas com união, a célula sai
  inteira e em ordem em 9.528 (98,4%); hoje, em 144. As que restam seguem cortadas como hoje, e nenhuma tem palavra fora do lugar. A régua não alcança
  590 das 20.970 uniões (2,8%).
- **Controle por ato nas mesmas edições (16.741 atos):** nenhuma letra trocou de ato, nenhum Id mudou, nenhum documento deixou de ser ocultado e 3 CPFs
  partidos passaram a ser. Mudam 420 atos em 74 edições: a correção vale para tabela comum, não só para concurso.
- **15/12/2022, retida:** os 1.731 "nomes" que somem foram rastreados um a um pela inscrição: sobrenome cortado pelo hífen e colado ao cargo pelo texto
  antigo. O nome verdadeiro dessas linhas sai inteiro na correção. Nenhuma linha certa piorou. 1.208 nomes de duas linhas continuam cortados, iguais ao
  texto de hoje (a contagem anterior, 2.260, vinha de um leitor que juntava duas pessoas).
- **12/04/2022, retida:** 2 de 119 nomes do tipo CPF, limite 1. São itens de licitação, não pessoas, e o "nome" antigo não corresponde à célula do PDF.
- **Trava nova:** `tools/doerj_conferir_listas.py`, só leitura: sequência, cobertura e associação por tipo de lista. Reprova o extrator de hoje nos 11
  dias medidos e, com a correção, só as duas datas acima. O limite não mudou. A coleta diária não a chama.
- **CPU, na máquina local:** edição comum, de 2,9 a 4,7 s para 4,7 a 5,1 s; pior caso, 05/01/2023, de 12,7 para 21,7 s. Na hospedagem, pior caso de 8,1 para
  17,2 s.
- **O que não resolve:** nome com quebra de linha no texto corrido continua fora da busca exata: isso é da consulta do site, não do extrator.
- **Falha antiga, fora daqui:** `tests/test_narrativa_css.py` falha igual em `origin/main`: procura em `painel.css` um bloco `@supports` que não está lá.
  O CI não roda esse arquivo.
- **Publicado em 24/12/2026, às 10h17**, só o extrator e a trava, com a recarga parada. Falta conferir a primeira coleta.
- **Falta, com decisão do responsável:** acelerar ou medir a trava em mês pesado, levar o executor do reprocessamento ao repositório, reprocessar os dias afetados e retomar a recarga. Ver
  `docs/recarga-retomada-segura.md`.

## Vídeo institucional na home do LupaLegal — 24/12/2026

**Publicado em 24/12/2026 às 21h18**, só a view de entrada e os quatro arquivos `public/assets/lupa/video-*`, com a view anterior em cópia de segurança privada. A produção estava igual ao `main` (`c21c6c3`) antes da troca. Banco, extrator, recarga, cron, autenticação e painel não foram tocados.

| Arquivo | SHA-256 |
|---|---|
| `entrada.php` anterior | `cf5e0be86c674ecdfcd4cdeec91cf77615ab2db4c789220d3b8e028a1066250d` |
| `entrada.php` publicada (LF) | `abb2213369465f627649162698d30231a0a740ff62f75d7e1b0d1b7cdbc6f870` |
| `video-apresentacao-20261224.mp4` | `4f1e56c63d8a156a2fca973256fb4ce8682fb081336fa1ac767ec64c28f40d2e` |
| `video-apresentacao-20261224.jpg` | `90ac98c502c58d8713547ec72082751fc6e8f446b8e318a4270ec75d434ed2c6` |
| `video-apresentacao-20261224.vtt` | `367a7fb7aea3357e7240fea3b32bd95548b496c9a4aa59555a831811124cb023` |
| `video-apresentacao.css` | `6ac42d49b415ff26395be81801f345a29ac31c5249e4fca8ac89092adf814835` |

Conferido em produção: home anônima 200 com o player no HTML do servidor; MP4 `video/mp4`, com pedido parcial 206; capa, legenda e CSS 200; reprodução e legenda no Chrome (26 trechos), sem início automático; largura de computador e de 375 px sem rolagem lateral; `/painel/`, `/painel/empresas` e `/painel/prazos` anônimos em 403.

**Limite conhecido:** o servidor entrega o `.vtt` sem `Content-Type`. O Chrome carrega a legenda assim mesmo; outros navegadores não foram testados. O ajuste seria uma linha no `.htaccess`, fora do escopo desta publicação.

## Prova CI descartável do snapshot SIGA (25/12/2026)

Protocolo sob teste: 8 verificações SQLite anteriores e 8 métodos MySQL 8.4 com falhas injetadas, duas sessões leitoras, guarda estrita de ambiente e atualização de histórico existente. No head 49d8154 do draft PR24, ambas CIs independentes aprovaram os 8 métodos sintéticos no MySQL descartável; integração cumulativa ainda depende de CI sobre a composição final. Para promover no sistema real, inventariar leitores/escritores, preservar a geração válida, provar rollback/concorrência no esquema real descartável e medir custo em escala. Nenhuma implantação ou alteração de score solicitada por este PR.

## Prova CI do consumidor normativo (25/12/2026)

41 testes SQLite e 9 guardas offline, prova MySQL 8.4 somente no runner GitHub-hosted e esquema owned aleatório. No head 5beced8 do draft PR25, ambas CIs independentes aprovaram 50/50 offline e a prova SQL sintética; integração cumulativa ainda depende de CI sobre a composição final. Pré-requisitos de integração: custódia autenticada e ordenação das gerações, testes concorrentes e recuperação operacional, custo, piloto cego separado de casos reais e revisão humana. Sem implantação, dados reais, score ou regras operacionais.
