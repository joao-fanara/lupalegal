# Reversão seletiva CAS T1 — protótipo sintético

**NO-GO de produção.** Código autónomo, sem driver, credencial, acesso a rede, CLI de aplicação ou alteração de branch.
`reverter_sintetico` recusa qualquer adaptador que não seja FakeTxn. A geração SQL é exemplo para futura prova,
não foi executada. Não há comando para carregar JSON ou autoaplicar. A matriz abaixo é obrigação de homologação,
não resultado executado. SHA candidato com gate SIGA: 82eeadedf2d34bd62930ba0baa82c6ef822229d9b699c978fb08203870c3a6c9.

## Contrato
Um dia fechado e até 200 atos, IDs pseudônimos nas fixtures. Imagens antes/depois completas por ato:
seis campos da fonte, todas naturezas (incluindo origem), três listas com todas as colunas e chaves de negócio
e IDs físicos. Lista vazia é ausência comprovada no escopo, não uma tabela faltante. Exige imagem antes/depois dos
mesmos atos, fonte/natureza iguais e delta válido T1. Imagens de outros estados ou ausência de corpo abortam.
A seleção do escopo real futuro deve ser completa e validada por inventário de **todo** dia afetado,
incluindo derivados preexistentes fora da seleção; capturar sem lacunas, sob exclusão verificável de escritores.
O código não descobre escopo real, e não prova que um arquivo foi efetivamente capturado do banco.
Amostra `imagens-ficticias.json` é representação tipada para inspecionar, não importável/executável.

Operações:
- Linha inserida por T1: apagar exclusivamente a chave e **todos** os campos da imagem posterior.
- Linha preexistente: restaurar somente campos modificados (NULO→valor, e `como` junto de preenchimento demonstrado
  de vigência); manter IDs, chaves e demais campos. Nenhuma reinserção de linha antiga removida é aceita.
- Curadoria divergente prévia `cnpj_divergente/razao_do_cnpj` não é sobrescrita; mudança posterior de qualquer campo,
  inclusive CNPJ/origem, aborta lote inteiro. FK/trigger inesperado é gate de ambiente real.

SHA-256 canônico (tipado, NULL distinto de vazio, Unicode sem normalização, Decimal de valor exato).
SHA antes, depois, plano e candidato; confirmação explícita obrigatória e reconstrução do plano para detectar
adulteração. Hash não autentica origem, não é assinatura. Comparação atual/final por igualdade canônica completa,
sem inferir igualdade por quantidade. Não gerar imagens reais a partir da memória do assistente ou com dados pessoais aqui.

Ordem proposta: por ato ordenado (binário, validar equivalência das chaves reais); travar pai, corpo, intervalo de
natureza, instrumento, licitação, empresa. Travar **todos** os atos antes de qualquer DML. Em RR, range lock via
prefixo de índice quando não há linhas também é obrigatório. SQL CAS inclui chave de negócio normal (índice)
e todas as colunas com igualdade null-safe, BINARY em textos, numeric/date/decimal por tipo.
Exigir affected rows ==1 por operação, releitura final inteira e exatidão da imagem anterior antes de commit.
Falha, timeout/deadlock, ausência, linha extra, mudança de fonte/natureza, curadoria ou CAS 0: rollback do lote inteiro.
Se todo estado já coincide com anterior, resposta `ja_no_estado_anterior`, sem DML; isso NÃO prova quem reverteu.
Estado misto (alguns atos antes e outros depois) recusa. Não há restauração de auto_increment, e gaps são normais.

## Limite da reversão
T1 protege a derivação enquanto a transação detém locks; não impede alteração posterior da fonte/natureza, nem impede
mudança independente da curadoria SIGA por ID ou tabelas de vínculos. Reversão verifica estado no momento da prova,
não detecta ABA (mudança e retorno exatamente à mesma imagem): ausência de escrita posterior não pode ser demonstrada
só pelo hash. Exigir quiescência verificável na janela real, incluindo cron/recarga/SIGA/importações/backfill e
qualquer job fora desse lock; não presumir que processo ausente prova janela segura. As tabelas auxiliares, caches,
sinais e novos atos fora do escopo exigem verificação operacional separada; esta prova não os reverte.
O script pré-PR22 instalado apaga/regrava toda a janela, portanto rollback de código **não** desfaz a escrita T1 e
o cron antigo não pode ser reexecutado antes da coordenação de rollback/dados. Não mover arquivo de produção agora.

## Matriz futura Percona 5.7.44-48 descartável (não executada)
Opt-in separado, loopback, versão exata e servidor exclusivo sem schema estranho. Dados sintéticos, schemas
mínimo com nomes de índice equivalentes e migrations reais. Validar primeiro PK/índices, engine, collation,
tipos, ordem de colunas e FKs/triggers (inclusive referências de outras tabelas) contra schema real.
Implementar adaptador SQL APENAS nessa fixture, sem liberar o fake para conexão de produção.
1. R1: reproduzir imagem antes→depois como T1, incluir lacuna legítima de CNPJ sem marcador SIGA, nova licitação
   e instrumento, vigência preenchida; capturar antes/depois por leitura sob transação/quiescência e verificar
   hashes; executar SQL CAS gerado e exigir ID/curadoria e conteúdo integral original. AUTO_INCREMENT só observa.
2. R2: repetir no estado anterior completo, exigir zero DML; estado misto antes/depois recusa.
3. R3: segunda DML falha (injeção), observar rollback integral inclusive a primeira e nenhuma perda. Outra prova
   altera uma coluna depois da leitura em adaptador adversarial para produzir CAS zero; rollback e no-go.
4. R4: ausência de ato/corpo/linha, linha extra, ID recriado, atualização de curadoria após canário,
   mudança de fonte ou natureza; cada um recusa antes de DML. Confirmar snapshot anterior do concorrente preservado,
   não restaurar cegamente. Inclui SIGA posterior zerando CNPJ e atualizando razão; espera ou recusa, nunca sobrescrever.
5. R5: sessões independentes: depois das travas de reversão, escritor tenta INSERT em range vazio,
   UPDATE/DELETE de derivado, natureza e corpo. Monitor por aresta waiter/blocker e objeto com polling >=250 ms
   (cache Percona 5.7 de 100 ms), nunca sleep como prova. Espera até commit/rollback. Contraprova RC para gap,
   ordem inversa/deadlock/timeout 1213/1205 e verificação de rollback total. Não alterar lock_timeout global.
   Provar também alteração concorrente COMMITADA antes da guarda (recusa lote sem DML).
6. R6: collation e comparação exata de texto (case/acento/NFC/NFD/espaço trailing), NULL/vazio,
   DECIMAL e data, chave de negócio textual e duplicidade. WHERE indexável + BINARY/null-safe deve atingir só 1.
   Gatilho fictício altera coluna depois de UPDATE: releitura final detecta e reverte tudo.
7. R7: metadados de referências/trigger inesperados bloqueiam execução; além de snapshots completos, verificar
   que canário só afetou escopo fechado, sem efeitos em vinculadas/score/auto_increment. Provar script antigo
   permanecendo inativo durante reversão; sem declaração de cobertura universal.

## Prova feita e pendências
`python -X utf8 -B -m unittest -v test_reversao_t1_cas`: 20/20 fake em memória.
Não executado: qualquer DML/DDL/Percona real, captura de imagens de produção, restauração real ou publicação.
Para canário futuro, implementar/adjudicar adaptador SQL de leitura/travas/CAS em Percona descartável,
validar código de captura de imagens reais, assinatura/procedência e custódia, demonstrar memória/CPU/timing,
verificar janela operativa e obter autorização específica. Sem essas portas, manter apenas plano.


## Atualização desta cópia privada — adaptador SQL e fixture real PREPARADA

Cópia autônoma dos blobs públicos exatos de 3214767dbbb7d16fb4d801bf7fc6b0aa5a770119:
script T1, dependências, fixture T1 e 17 migrations selecionadas; nesta edição apenas o script recebe o gate CNPJ de sete linhas, SHA novo exato. O protótipo
original de fake permanece em pasta separada; aqui o protocolo interno _reverter é reutilizado pelo
adaptador SQL privado da fixture. A API pública reverter_sintetico continua recusando SQL; o módulo
de teste só abre conexão explicitamente no seu main protegido, nunca no import. Sem segredo ou
endereço de servidor de produção. Não usar a fixture sobre backup com dados reais.

A fixture proposta `tests/contratacoes_v3_fixtures/provar_reversao_t1_percona57.py` captura imagens
fictícias no banco usando lock atual de pai/corpo/naturezas e três tabelas, sob transação RR, e rolback
da captura sem DML. Prepara três atos fictícios, usa o **T1 real exato** para gerar delta da carga nas
três tabelas, exige presença de operações restore e delete; prova futura aplica CAS SQL, releitura
e commit. Testa imagem anterior/depois, repetição, falha/cas0 após primeira DML, alterações posteriores
de fonte/natureza/curadoria, linha extra/ausente e ato ausente, estado misto, espera real entre sessões com
barreira e aresta waiter/blocker, 1205, deadlock 1213 com identificação da vítima, alteração ABA retornando
ao mesmo estado como contraprova do limite, e espaços trailing por CAS BINARY. Captura privada de fixture
não é mecanismo de produção nem prova de quiescência entre imagens. A prova não foi executada.

Futuro comando, **somente em novo contêiner Percona 5.7.44-48 descartável e com autorização explícita**:
`LUPA_REVERSAO_PERCONA_DESCARTAVEL=1` mais variáveis de conexão fictícias da T1, senha explícita, host
loopback e zero schemas externos. Executar independentemente `python -B tests/contratacoes_v3_fixtures/provar_reversao_t1_percona57.py --schema minimo`
e mesma linha com `--schema migracoes`. Não fornecer creds reais. Não executar isto no notebook agora.
Exige RR, deadlock detector ligado e asserções ativas. Usa a guarda de version/schema aleatório da T1,
nome lupa_t1_* verificado, e DROPs apenas do seu próprio schema descartável. O schema mínimo nomeia
índices/PK de acordo com migrations; não é alteração da base real. Os logs só precisam conter resultados
sintéticos e agregados, não valores de dados reais.

Verificação desta cópia: 29/29 testes offline (20 FakeTxn + 9 adapter fake, DDL, seed puro, SHA, opt-in e gate).
O teste de banco sem opt-in recusou antes de abrir conexão; nenhum PyMySQL importado no fixture import.
Asserções de SQL/Percona são escritas, não homologadas. NO-GO de produção permanece.

## Gate SIGA — alteração única do candidato, fixture R0 e CI privada

O patch T1-CNPJ-gate.patch materializado da Library foi aplicado exatamente sobre o SHA acc8c95b...,
resultando no SHA 82eeaded... confirmado por SHA-256. O ZIP original e seu manifesto de 29 entradas
foram conferidos antes da cópia. Nenhum outro módulo operacional mudou, nenhuma migração adicional.
A versão gate diferencia NULL/NULL legítimo dos marcadores SIGA não-NULL, inclusive string vazia.
Qualquer marcador na tabela de empresas retém o ato inteiro: nem mesmo vigência independente pode ser preenchida.
A reversão recusa qualquer delta nas três tabelas se a imagem anterior de um ato carrega marcador;
o ato estático permanece no escopo travado, e sua alteração posterior ainda aborta o lote.

Novo R0 (preparado, **não executado em DB**): cinco estados (ambos, somente CNPJ divergente,
somente razão, marcador vazio, CNPJ coexistente); após carga exige exatamente um ato retido,
imagem anterior idêntica inclusive fim ausente, todas DML registradas e nenhuma para esse ato.
Outros dois atos ainda geram instrumentos/licitações; a reversão só remove as linhas desses
atos e mantém a curadoria intacta. R1 demonstra lacunas realmente legítimas (ambos marcadores NULL),
retorno do CNPJ documental e preenchimento do fim, reversão da carga sem restaurar CNPJ rejeitado.
As provas R2–R7 mantêm as mesmas contraprovas; ABA continua limite de estado, sem cobertura universal.

Proposta de workflow limitado à branch exata (push; dispatch adicional se disponível): .github/workflows/contratacoes-t1-gate-reversao-percona57.yml,
branch dedicada codex/contratacoes-t1-gate-reversao-percona57-20261226. Não publicar sem revisão e autorização: push nessa branch dispara as provas; workflow_dispatch isolado pode exigir workflow no default branch.
O SHA-candidato, manifesto e ausência de migration 080 ficam pinados; duas jobs de schema independentes
(sem fail-fast), cada qual roda T1 C1–C7 e reversão R0–R7 conservando APROVADO apenas se ambos
os códigos de saída forem 0. Serviços Percona exclusivos da CI, loopback, senha fictícia, sem segredos.
Adaptação SQL é fixture test-only, não deve ser instalada em produção, nem servir para aplicar
reversão em banco real. Nenhum banco foi aberto nesta edição. Gate de publicação continua NO-GO.


## Integração isolada para CI
Neste patch de branch, os arquivos auxiliares e testes ficam em tests/contratacoes_v3_fixtures/. O manifesto é MANIFESTO-T1-GATE.json e o verificador verificar_manifesto_t1_gate.py neste diretório. A amostra JSON ilustrativa do ZIP foi omitida pois não é usada pelo executor/fixture; README raiz, migrations e dependências são mantidos byte a byte. A checagem SHA do teste anterior passa a pinçar a candidata pós-gate, sem mudar o workflow histórico da branch antiga. Nenhum teste Percona executado nesta revisão.
