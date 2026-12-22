# Trava de identidade para o reprocessamento histórico do DOERJ

**Data:** 21/12/2026

**Base:** `9c3a86b7a07c5d5358231bd94f1e9c3763e55f27` (`feat/t26-beneficio-doacao`)

**Escopo:** bloqueio reversível da recarga histórica; sem recarga real, banco de produção, cron diário ou patch `f8a1fd1`.

## Situação

`Recarga.um_dia()` baixa os PDFs para uma pasta limpa, extrai um JSONL por PDF e apaga os arquivos depois da carga. O nome do PDF é a única origem de `data_pub`, `caderno` e `sequencia` no JSONL (`doerj_extrair.dados_do_nome`). Em uma pasta limpa, `doerj_download.destino_por_guid()` ainda não tem fichas antigas para reconhecer o GUID e numera as duas Parte I pela ordem da listagem.

O carregador procura a edição existente por `(data_pub, caderno_slug, sequencia)` e faz `UPDATE edicoes SET guid=COALESCE(guid_novo, guid) ...`. Se a listagem mudou de ordem, o GUID novo pode ocupar a linha da outra edição: a carga substituiria o GUID existente e penduraria os atos no `edicao_id` errado. O cron diário não participa desse caminho de pasta limpa e não deve ser mudado.

À época desta decisão, o patch candidato `f8a1fd1` não estava no objeto local nem tinha sido transferido ao Fanara; a trava abaixo foi feita de forma independente. As duas entregas locais foram integradas depois no worktree `t26-integracao-recarga` (branch `integracao/t26-recarga-guid`), sem publicação.

## Alternativas

1. **Trocar a chave estável de `edicoes` para GUID no banco inteiro.** Exigiria migração, mexeria em URLs, chaves estrangeiras e no cron, além de não haver garantia de GUID oficial preenchido no acervo antigo. Rejeitada: impacto desproporcional e fora do recorte.
2. **Remapear silenciosamente a sequência extraída para a sequência que o GUID ocupa no banco.** Faria a carga continuar com uma numeração diferente da que o extrator gravou nos atos e poderia esconder uma mudança de publicação. Rejeitada: a divergência precisa de decisão humana, não de uma correção presumida.
3. **Trava opt-in no carregador, acionada só por `Recarga.um_dia()`.** Antes de escrever qualquer JSONL do dia, confere as identidades oficiais das fichas laterais e exige que cada edição já cadastrada mantenha o mesmo par sequência × GUID. Qualquer conflito interrompe o lote inteiro; no caminho autorizado, o `UPDATE` não inclui `guid`. Escolhida: pequena, reversível, sem migração e sem mudar o comando diário.

A pesquisa rápida no GitHub (21/12/2026) encontrou o mesmo princípio em cargas idempotentes: chave natural imutável e restrição única para detectar duplicidade, em vez de confiar na ordem de chegada. Exemplos consultados: [adaptador de outbox com chave idempotente natural](https://github.com/jim-technologies/temporaless/tree/v0.8.2/adapters/go/outbox#1) e [troca de helpers `get_or_create` por restrição única e tratamento de conflito](https://github.com/getsentry/sentry/pull/119978). Nenhum código foi copiado; a decisão concreta é local e conservadora.

## Contrato da trava

A opção de linha de comando do carregador é `--trava-guid-oficial`. O cron diário chama o mesmo script sem a opção; `tools/doerj_cron.py` não é alterado. A recarga histórica passa a opção em `Recarga.um_dia()`.

Com a opção ligada:

- cada JSONL não vazio precisa de PDF localizável em `--pdf`, ficha lateral `.json` legível e um `guid` no formato UUID oficial; ausência, JSON inválido ou valor sintético como `sem-guid-…` interrompe;
- os registros de um mesmo JSONL precisam declarar a mesma data, o mesmo caderno e a mesma sequência;
- dois arquivos de entrada não podem repetir `(data_pub, caderno, sequencia)` nem GUID oficial;
- para cada grupo `(data_pub, caderno)` existente no banco, toda linha precisa ter GUID oficial; o conjunto de pares `(sequencia, guid)` do banco precisa estar contido no conjunto de entrada, sem troca de GUID entre sequências. Sequências novas, sem GUID já usado, continuam podendo ser inseridas;
- um GUID de entrada que já exista em outra data, caderno ou sequência é colisão;
- a conferência do lote inteiro ocorre antes de qualquer `UPDATE`, `INSERT`, `REPLACE` ou `extraido_em`.

No caminho autorizado, a edição existente é atualizada pelo seu id, mas a instrução SQL não atribui `guid`; o valor já gravado permanece. Inserções novas continuam gravando o GUID oficial recebido. Sem a opção, o comportamento anterior do carregador e do cron é preservado.

## Erro, retomada e limite

O lote conflitante termina com código 1 e mensagem em stderr contendo dia, caderno, sequência(s) e GUID(s) envolvidos. `Recarga.rodar(..., check=True)` transforma isso em `CalledProcessError`; `Recarga.tudo()` não avança `ultimo_dia` e não marca derivados. Na integração com a retomada segura, PDFs, fichas e JSONLs vivem em diretórios temporários novos por tentativa e são removidos pelo contexto mesmo na recusa; resíduos antigos na raiz não participam da validação nem da carga. O diagnóstico fica no código de saída, na mensagem do carregador e na exceção, com checkpoint e banco preservados.

A trava não infere qual edição é a certa, não corrige GUID, não cria tabela nem altera dados existentes. O rollback é reverter os arquivos deste commit. Ela não autoriza a recarga real nem substitui backup, restauração isolada, conferência de identidade e revisão externa.

## Provas previstas

- regressão unitária: `Recarga.um_dia()` entrega `--trava-guid-oficial` ao carregador; o caminho diário continua sem a opção;
- MySQL local descartável, com PDFs/fichas/JSONLs sintéticos e GUIDs inventados no formato oficial:
  - duas Parte I de 15/01/2024 com sequências 1 e 2 trocadas entre as fichas: código 1, mensagem de divergência e snapshot de `edicoes`, `atos` e `ato_corpo` inalterado;
  - GUID repetido em outro lugar do lote: código 1 antes de a primeira edição válida ser atualizada;
  - ficha sem GUID e edição antiga com GUID sintético: código 1 e snapshot inalterado;
  - reprocessamento coerente, com o mesmo par sequência × GUID: código 0, corpos/ementas atualizados, GUID antigo preservado;
- suíte focada, suíte completa, autotestes, `python tools/archify_painel.py --verificar`; se a checagem acusar atraso, regenerar pelo comando oficial depois do commit, sem desabilitá-la.

Não entram nesta entrega: recarga real, banco/SSH de produção, leitura de `config/config.php`, PDFs oficiais com dados pessoais, alteração de cron, migração, push ou deploy.
