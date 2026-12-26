# Retomada histórica do IOERJ: verificações antes de produção

Este ajuste é uma prova local isolada, baseada em `9c3a86b` e integrada localmente à trava de GUID da recarga. Não equivale a autorização técnica para gravar no banco real. Não inclui mudanças na carga diária ou no processo de publicação.

## O que o ajuste prova

- Se o mês termina com os dias processados, mas falha antes dos derivados, a retomada faz os derivados desse mês antes do seguinte. O estado é substituído de forma atômica, um estado inválido interrompe a recarga, e a leitura preserva o checkpoint legado e seus incidentes.
- Download e extração usam diretórios novos por tentativa. Na Parte I, data, GUID, URL de origem, tamanho, assinatura PDF e SHA-256 precisam bater com os arquivos acabados de baixar. Uma Parte I residual não qualifica um dia para tolerar falha de caderno auxiliar. Qualquer falha principal permanece bloqueante.
- O tipo HTTP é reconhecido sem distinção entre maiúsculas e minúsculas, sem aceitar HTML, PDF sem tipo ou corpo inválido.
- A recarga não usa uma listagem vazia como prova de que não houve edição. Para aceitar a resposta ambígua do endpoint do dia, exige também um dia explicitamente marcado sem edição na cópia verificada do [calendário público do IOERJ](https://www.ioerj.com.br/portal/modules/conteudoonline/do_seleciona_data.php). A aplicação confere cobertura de todos os meses necessários, a data de cada link e o SHA-256 da cópia. O hash fixa o arquivo conferido, não prova a origem de um arquivo desconhecido. Uma publicação na listagem do dia, contrariando o calendário, interrompe o processamento para revisão.
- `Recarga.tudo()` mantém `recarga.lock` por toda a execução histórica. Outra recarga histórica na mesma pasta de trabalho recebe `RecargaEmAndamento` (código 75 no CLI) antes de ler ou alterar estado e banco. A trava usa `msvcrt.locking` no Windows e `fcntl.flock` no POSIX; o `cron.lock` diário continua sendo pego só ao redor de cada etapa, e o cron não foi alterado.
- Na carga histórica, todos os JSONLs do dia são validados e gravados na mesma conexão e transação, com `SELECT … FOR UPDATE` nas edições existentes e um único `commit` no fim. Falha em qualquer arquivo — inclusive depois de outro já ter escrito — executa `rollback` e reverte o lote inteiro; repetir depois é idempotente, sem duplicatas.

## Portões de produção ainda abertos

1. **Identidade das edições.** A recarga histórica agora chama o carregador com `--trava-guid-oficial`: ficha oficial obrigatória, conferência do lote inteiro antes da primeira escrita, recusa de divergência/colisão/GUID ausente e `UPDATE` que não atribui `guid`. Isso impede a troca silenciosa de edição pelo fluxo conhecido, mas não descobre qual é a ordem oficial nem corrige um vínculo existente. Antes de qualquer retomada real, comparar GUID e sequência do banco com as edições oficiais atuais, especialmente dias com múltiplas Partes I (15/01/2024 e 14/12/2026); validar e corrigir o vínculo em banco descartável primeiro. Não inferir publicação de links com PDFs que não correspondem ao GUID.
2. **Base e rota de reversão.** Antes da primeira escrita, produzir um backup consistente aprovado e restaurá-lo num banco isolado. Conferir as tabelas afetadas por edição, atos, corpos, relações, contratações, acordos, cargos, prazos e créditos, referências externas e cobertura de dados recentes. Reversão de scripts ou do checkpoint não restaura dados. Um restore global não deve apagar escritas legítimas posteriores do cron ou do app: coordenar uma janela de escrita exclusiva ou provar reversão de dados granular que preserve essas escritas.
3. **Não reiniciar sem o checkpoint original.** Conferir, copiar e registrar hash do estado real do intervalo 2015-01-01 a 2026-12-17 fora da pasta de trabalho; verificar em produção se a última data ainda é 2016-02-10, se há incidentes, se ninguém está processando o lote e se a próxima data esperada é 11/02/2016. Estado inexistente permite uma execução nova, mas não permite uma retomada real. Não mudar o intervalo para criar um checkpoint novo. Usar exclusão mútua durante toda a recarga histórica (além do bloqueio diário compartilhado por etapa); impedir concorrência por outro processo histórico e manter a janela do cron diário.
4. **Plano executável e verificado.** Confirmar os hashes em produção, a memória e o disco (temporários podem sobrar se houver encerramento abrupto), os limites de CPU, a lista total de edições e a divergência em relação à medição anterior. Demonstrar retomada, reversão e comparação de IDs e contagens num banco descartável, incluindo 11–12/02/2016, 15/01/2024, 23/05/2024 e 27/11/2024. Uma listagem ambígua que não pode ser validada pelo calendário permanece bloqueante.
5. **Pós-carga.** Acompanhar incidentes, confirmar derivados de todos os meses (em particular a fronteira da retomada), comparar edições/atos por janela e validar amostras públicas sem expor dados pessoais. A conclusão só pode ser declarada após conferir o estado e a consistência dos dados, não só um processo com código de saída 0.

## Riscos residuais após a trava e a transação única — 21/12/2026

- **Escopo da exclusão mútua.** `recarga.lock` fica na pasta `--trabalho` e bloqueia outra recarga histórica que use a mesma pasta; duas recargas com pastas de trabalho diferentes apontando para o mesmo banco não compartilham essa trava. O `cron.lock` continua sendo adquirido apenas por dia/etapa, então o cron diário pode rodar nos intervalos entre etapas; ele não é bloqueado durante horas pela recarga histórica. Não há trava consultiva global no MySQL.
- **Concorrência fora do protocolo histórico.** A transação única e o `FOR UPDATE` fecham a janela entre validação e gravação dentro da carga histórica. Escritores que não obedecem à `recarga.lock` — por exemplo, o cron diário em outra etapa ou um carregador manual direto — ainda podem disputar as mesmas linhas. Os índices únicos e o InnoDB protegem a integridade; espera, deadlock ou timeout viram erro e rollback, mas não há retentativa automática. O tamanho e o tempo dos locks de uma transação de dia inteiro ainda precisam ser medidos no acervo real.
- **Commit do banco e checkpoint não são atômicos entre si.** O commit acontece dentro do processo carregador; `marcar(dia)` grava o estado depois que o processo retorna. Queda entre os dois faz o dia ser reexecutado na retomada; as chaves naturais tornam a nova tentativa idempotente, mas não existe transação distribuída entre MySQL e arquivo de estado.
- **Diagnóstico sem resíduo reutilizável.** Os PDFs, fichas e JSONLs da tentativa ficam em diretórios temporários novos e são removidos pelo contexto mesmo quando a carga é recusada; resíduos que já estivessem nas pastas antigas são ignorados, não validam o dia e permanecem intactos. O diagnóstico disponível após a recusa é o código de saída, a mensagem do carregador e o checkpoint/banco anteriores — não uma cópia forense automática dos PDFs da tentativa. Um encerramento abrupto ainda pode deixar temporários no disco e exige limpeza/conferência operacional.
- **Cobertura local e Linux.** As provas integradas usam rede falsa no downloader, derivados do mês e dois passos finais substituídos na retomada, além de MySQL descartável e PDFs sintéticos. A execução local foi Windows/Python 3.14, exercitando a trava `msvcrt.locking` em threads e entre dois processos; o ramo POSIX `fcntl.flock` e o CI Linux/Python 3.9 não foram executados. No Windows, `com_trava` é chamado diretamente porque `fcntl` não existe. Nada disso substitui a restauração isolada, a conferência de identidade com os dados reais ou a validação no CI Linux.

## Ensaio no backup real restaurado — 22/12/2026

O backup diário do servidor foi restaurado em MySQL 5.7.44, a versão da produção, só em 127.0.0.1 e com senha. O SHA-256 do arquivo é o mesmo nos dois lados. **Produção não foi alterada.** Datas e casos ficam no relatório privado.

| Prova | Resultado |
|---|---|
| Restauração | 77 tabelas e 9.003.722 linhas, iguais à contagem feita direto no dump; 20 chaves estrangeiras sem órfão; 898.695 atos, todos com corpo |
| Lote do checkpoint real (retoma em 11/02/2016, para em 29/02) | nenhum Id perdido, 47 atos novos, 158 corpos corrigidos, atos fora do mês intactos; repetir não muda nada |
| Reversão do lote | 47 atos novos saem, 562 voltam, 2 gravações manuais posteriores ficam |
| Concorrência | linha presa: rollback do dia; duas cargas do mesmo dia: resultado de uma; cron de outra data em paralelo: os dois gravam; segunda recarga: barrada |
| Queda | processo morto no meio da transação: banco intacto; queda entre commit e ponto: repetir não muda nada |
| 42 datas de risco e controle | 35 aceitas sem perder ato e com repetição idêntica; 7 recusadas com o banco intacto |
| Cópias sem edição de um dia | 251 de 251 provadas por PDF, texto, colunas e dependências; removidas e devolvidas com o banco idêntico |
| Datas recusadas | 6 têm correção provada; 1 continua sem prova, porque o texto do banco não é o do PDF oficial atual |

**Limites do ensaio.** Os PDFs vieram do acervo local e não da rede. O corpo dos atos ficou só nas janelas ensaiadas, com o índice FULLTEXT real, porque o índice completo não coube no disco da máquina. `doerj_prazos.py` e `doerj_credito_decretos.py`, que rodam uma vez no fim, não foram ensaiados. O tempo no servidor não foi medido.

## Plano em lotes

Um lote é um mês. `doerj_recarga.py` guarda a imagem do mês antes de começar (`doerj_lote.py guardar`) e a fecha depois dos derivados (`fechar`). Em todas as chamadas, o mesmo `--inicio` e `--fim` do checkpoint, o calendário conferido e uma opção `--reter` para cada data sem identidade decidida.

1. **Piloto:** `--parar-em 2016-02-29`. Conferir, reverter com `doerj_lote.py reverter --aplicar`, conferir de novo e só então refazer.
2. **Segundo lote:** `--parar-em 2016-03-31`, para medir tempo, memória e disco de um mês inteiro.
3. **Por ano:** `--parar-em` em 31 de dezembro, com conferência a cada parada.
4. **Fim:** sem `--parar-em`. Rodam os prazos e os créditos; a saída 3 quer dizer que terminou com incidentes a conferir.

Depois de refazer um mês revertido, o ponto precisa voltar ao fim do mês anterior: restaurar a cópia do arquivo de estado feita antes do lote e apagar as duas imagens daquele mês.

### Só começa se

- houver autorização expressa para a recarga;
- os hashes dos scripts no servidor forem os do commit integrado, com cópia do que estava lá;
- o backup do dia tiver sido copiado e o arquivo de estado também, com SHA-256 anotado;
- o ponto ainda for 10/02/2016 e nenhum outro processo `doerj_` estiver rodando;
- o disco tiver folga para as imagens do lote e para o backup diário;
- cada data recusada estiver corrigida com autorização ou listada em `--reter`.

### Para e reverte o lote se

- algum Id que existia antes não existir depois;
- um ato mudar de edição, ou um ato fora do mês mudar;
- aparecer um incidente que não seja data retida nem caderno auxiliar;
- o cron diário falhar ou atrasar, ou o site passar a responder erro;
- a reversão do piloto não devolver o mês.

Edição sem nenhuma matéria não é sucesso: vira incidente `extracao`, não entra no banco e é conferida à mão.

## Reprocessar só os dias com nome partido — 24/12/2026 (ensaiado no clone, não aplicado)

Ensaio no clone 5.7.44, com o estado de hoje reposto em 04/04/2022 e 05/01/2023: 65 textos corrigidos, nenhum ato perdido ou criado, conteúdo dos outros
dias igual (só `atualizado_em` muda, como na coleta diária), repetição igual, ponto da recarga e incidentes de 2016 intactos. A reversão devolveu tudo,
menos o ato editado depois de propósito, que foi preservado. O executor do ensaio recusou as quatro datas retidas e 2026 sem gravar nada.

Repetido em 24/12/2026 com o commit `47d84e4`, tirado do Git e conferido por hash, nos mesmos dois dias: mesmos resultados. As duas datas retidas também
foram recusadas e não mudaram. As outras 66 tabelas, Prazos e Créditos inclusive, ficaram iguais, e nenhum programa de prazos ou créditos foi chamado.
O executor do ensaio ainda é um protótipo fora do repositório.

### Passo 1: publicar só o extrator, sem retomar a recarga

**Diff.** Um arquivo que a produção executa, `tools/doerj_extrair.py`, e um que ela não chama, `tools/doerj_conferir_listas.py`. Nada de banco, cron,
migração ou interface.

**A trava não toca a coleta diária.** `doerj_cron.py` não a chama, e ela não teria como rodar ali: compara com a imagem de antes do lote, que só a recarga
faz. Ela só lê, e só o executor da recarga usa o resultado para parar. Na coleta, o que pode interromper é o próprio extrator: o cron o chama num
processo só, com todos os PDFs da janela, e a hospedagem mata o processo aos 120 s de CPU. Por isso os portões de CPU e de falha abaixo.

Portões antes da troca, todos no servidor, sem banco e sem tocar o arquivo em uso:

1. O hash de `tools/doerj_extrair.py` em produção é `f74a3dfb…3badd06`. Se for outro, parar: alguém publicou depois.
2. Nenhuma coleta ou recarga em execução, e fora da janela de 8h45 a 9h45.
3. Cópia do arquivo atual em `~/doerj-var/publicacao-<data>/`, com o hash conferido.
4. Os dois arquivos novos em pasta à parte, tirados do Git e não da cópia do Windows, que troca as quebras de linha. SHA-256: extrator `f24a34e5…fde73e9`,
   trava `9eaf3639…53bfab4d`; `--autoteste` passa ali com o Python de produção.
5. Rodar, da pasta à parte e com saída temporária, os PDFs da última coleta nos dois extratores: mesmos Ids na mesma ordem, mesma contagem, nenhuma letra
   mudando de ato, documentos ocultados nunca a menos, nenhum aviso de fio ilegível e CPU do novo abaixo de 60 s.

**Ensaio de desempenho na hospedagem, 24/12/2026, 10h12 a 10h16.** Pasta à parte, sem banco na extração, um processo por vez, `nice` 19 e CPU limitada
a 60 s. Nada foi publicado. Portões 1, 2, 4 e 5 cumpridos nesse momento; repetir 1 e 2 no dia da troca.

| Caso | CPU hoje | CPU novo | Memória hoje e novo |
|---|---|---|---|
| Edição mais recente, 23/12/2026 (média de duas rodadas) | 2,6 s | 2,5 s | 99 e 100 MB |
| 04/04/2022, edição principal | 3,1 s | 4,5 s | 92 e 93 MB |
| 05/01/2023, caderno das listas (o mais pesado conhecido) | 8,1 s | 17,2 s | 159 e 162 MB |
| Três PDFs da última coleta num processo | 6,5 s | 7,2 s | 103 e 104 MB |

Mesmos Ids, ordem, páginas e contagem; nenhuma letra trocou de ato; ocultados iguais; nenhum aviso; trava ok. É uma edição por caso: não cobre outras
listas gigantes de 2023 a 2025.

**A trava custa CPU demais para um mês pesado num processo só.** Só o caderno de 05/01/2023 levou 20 s na máquina local. Antes de retomar a recarga,
medir ou acelerar a trava, sem mudar os limites. Não afeta a coleta, que não a chama.

Troca: `mv` no mesmo disco, que é instantâneo, e novo hash conferido. **Volta:** o mesmo `mv` com a cópia. Texto já gravado pela versão nova continua
válido; se for preciso, o cron com `--inicio` e `--fim` relê aqueles dias com a versão antiga.

Depois da primeira coleta: `ultimo-sucesso.json` do dia, contagens, log sem erro. Falhou, volta a cópia no mesmo dia.

**Publicado em 24/12/2026, às 10h17**, com autorização do responsável e a recarga parada. Portões reconferidos com as travas da coleta e da recarga seguras durante
a troca; hashes finais `f24a34e5…` e `9eaf3639…`; `--autoteste` ok; a última edição saiu com as mesmas 401 matérias. Cópia para a volta em
`~/doerj-var/publicacao-20261224-101749/`. **Pendente:** conferir a primeira coleta. Enquanto este branch não entrar no `main`, publicar
`tools/doerj_extrair.py` a partir do `main` desfaz a correção.

### Passos seguintes, cada um com autorização própria

2. Levar o executor do ensaio ao repositório, com teste.
3. Fazer cópia de segurança do banco e listar, só com leitura, os dias em que a trava reprova de 2016 a janeiro de 2023.
4. Reprocessar esses dias, um a um, com pasta de lotes própria. Não usar `doerj_recarga.py` com intervalo de um dia: no fim do intervalo ele roda
   Prazos e Créditos. Não tocar no ponto da recarga.
5. Reprovou, para e reverte o dia. Repetir um dia exige `fechar` de novo: os derivados ganham id novo, e a reversão os preserva por cautela.
6. Para reverter um mês inteiro depois disso, reverter antes os dias reprocessados.
7. Só então retomar em fevereiro de 2023, com a trava das listas somada às do mês.

**12/04/2022 e 15/12/2022 ficam retidas** no passo 4 até decisão específica: a trava as reprova, e o limite não muda. O que se sabe de cada uma está em
`STEPS.md`. Reter significa deixar os textos como estão hoje.

As quatro datas de identidade retida (15/06/2018, 15/06/2021, 16/09/2024 e 10/10/2025), os quatro incidentes auxiliares de 2016 e o ano de 2026 ficam
de fora.
