# Bateria de triagem: o painel responde a uma denúncia real? (27/11/2026)

Objetivo do produto (decisão do usuário em 27/11/2026): ser a melhor ferramenta para **quem recebe a denúncia e faz a triagem**.
Regra de trabalho: cada passo termina com uma medição, e a medição decide o passo seguinte.

## Método

- **Bateria:** 25 denúncias em `dados/triagem/bateria.csv` (fora do Git). São 20 casos reais com achado apurado pela CGE-RJ
  (`dados/cge/estudo`), reescritos como chegariam de um leigo: sem acento, com a sigla do órgão, nome incompleto, popular ou fora de
  ordem. Mais 2 só com o número do processo e 3 de controle (estatal legítima, empresa inventada, nome com erro de digitação).
- **Execução:** `tools/medir_triagem.php`, no servidor, contra o painel de produção por HTTP, como o triador: busca pelos termos da
  denúncia (ou pelo processo) e abre a ficha. Mede se a empresa é achada e em que posição, se a ficha mostra o contrato com o órgão
  citado e o sinal da alegação, e o tempo. Link de acesso criado no servidor e revogado ao fim; só leitura.
- **Ressalva:** os processos de D07 e D22 são da auditoria da CGE, não da contratação; saem da conta da busca por processo.

## Rodada 1 (linha de base, 27/11/2026, antes das correções)

| Medida | Resultado |
|---|---|
| Empresa localizada com o texto da denúncia | 17 de 20 (14 no primeiro termo) |
| Falhas por grafia | 3: palavras fora de ordem, nome popular, erro de digitação |
| Falso "não está no acervo" | 1, para empresa com 127 contratos (nome digitado com erro) |
| Contrato com o órgão citado visível na ficha | 10 de 20; em 8 dos outros 10 o contrato está no SIGA e a ficha o escondia (`$soSiga`) |
| Fora do acervo | 2 (uma OSS; uma empresa só multada, sem contrato no acervo) |
| Sinal específico da alegação | sócio servidor não detectado (D07); recuperação judicial só dentro da razão social (D08) |
| Busca por processo (válidos) | 1 de 1 |
| Controles | empresa inventada: "não está no acervo" (correto); estatal: achada |
| Tempo | busca cerca de 1,1 s (6,3 s na primeira, a frio); ficha 0,2 a 1,0 s |

**Decisão provocada:** corrigir primeiro o que muda a resposta da triagem com menos esforço: (1) contratos do SIGA sempre na ficha;
(2) busca com palavras em qualquer ordem e "você quis dizer" antes de qualquer resposta de ausência; (3) selo para recuperação
judicial, liquidação ou falência que já constam na razão social. Depois, rodar a mesma bateria e comparar.

## Rodada 2 (27/11/2026, depois do commit `a92a431`, publicado com md5 conferido)

| Medida | Rodada 1 | Rodada 2 |
|---|---|---|
| Achada no primeiro termo | 14 de 20 | 16 de 20 (palavras fora de ordem passam a achar) |
| Erro de digitação | falso "não está no acervo" | acha a empresa certa em 1º lugar (sugestão) |
| Contrato com o órgão citado visível na ficha | 10 de 20 | 16 de 18 achadas; as 2 restantes são variações de nome do órgão (SECID/SEIOP, SETRAM/SETRANS) |
| Tempo | busca ~1,1 s | busca ~1,1 s; sugestão ~1,1 s |

**Regressão:** "DAS Engenharia" foi de 1 para 80 resultados: "das" está entre os conectivos descartados, mas ali é a sigla da empresa.
**Medido para a próxima decisão:** a base federal (CEIS/CNEP) tem 10.382 raízes de pessoa jurídica no país, e o SIGA tem 185 empresas
punidas que nunca contrataram; o painel não mostra nada delas porque só busca no acervo de quem contrata. Exemplo: uma empresa multada
pela CGE-RJ está no CNEP e o painel diz "fora do acervo". Outra empresa multada (2022) não está em base nenhuma: lacuna da origem.

**Decisão provocada:** (1) corrigir a regressão das siglas (trecho exato primeiro; sigla em maiúsculas não é conectivo); (2) responder
"essa empresa já foi punida?" mesmo fora do acervo, pelo CEIS/CNEP e pelo SIGA (só pessoa jurídica); (3) resumo dos órgãos contratantes
no topo da ficha (sigla e nome), para o órgão citado ser achado de olho. Caso novo na bateria: D26 (multada no CNEP, sem contrato).

## Rodada 3 (27/11/2026, depois do commit `fba1fcc`, publicado com md5 conferido)

- **Siglas:** "DAS Engenharia" voltou de 80 para 2 resultados (sigla em maiúsculas mantida, trecho exato primeiro).
- **Sanções fora do acervo:** a busca agora consulta CEIS, CNEP e SIGA (só pessoa jurídica: `tipo_pessoa = 'J'` com CNPJ de 14 dígitos,
  conferido no banco: 16.425 linhas J, 9.034 F sem CNPJ). Termos genéricos trazem sanções de outras empresas com a mesma palavra
  ("Omega": 7; "Evolucao": 6), como contexto.
- **Resumo de órgãos** no topo da ficha: o órgão citado aparece de olho. Os dois casos sem casamento continuam sendo nomes diferentes
  do mesmo órgão na denúncia e na base (SECID/SEIOP, SETRAM/SETRANS).
- **Nova regressão, perigosa:** "Litoranea" passou a mostrar só a sanção de OUTRA empresa com "litoranea" no nome e escondia a sugestão
  da Lytorânea (127 contratos), porque a sugestão era suprimida quando havia sanção. Corrigido em `f2abe10`: a sugestão aparece sempre
  que fila e acervo vêm vazios, e a mensagem pede conferir o CNPJ. Lição: toda mudança na busca roda a bateria inteira, inclusive os
  controles; foi o controle D25 que pegou.
- D26 (multada pela CGE-RJ): está no acervo (14 contratos no SIGA) e é achada em 1º lugar.

**Decisão provocada:** publicar `f2abe10` depois da prova; em seguida, os itens aprovados da revisão de UX (bloco "Para a triagem",
busca única, `?orgao=` da busca para a ficha, resumo de uma página) entram pela outra sessão, em cima destes commits, e a bateria roda
de novo. Medida nova a acrescentar na próxima rodada: tempo até a resposta (o triador sabe se procede) e não só "achou a empresa".

## Rodada 4 (28/11/2026, com as telas de triagem da revisão de UX: `e0637de` e `bc397c8`, e a correção `f2abe10`)

Medida nova: a ficha aberta com `?orgao=SIGLA` (o órgão da denúncia) e o número de contratos com ele no bloco "Para a triagem".

| Medida | Resultado |
|---|---|
| Achada no primeiro termo | 17 de 20; "Litoranea" de volta em 1º lugar (a correção `f2abe10` funcionou em produção) |
| Contratos com o órgão citado no bloco da triagem | 17 de 20 achadas (FSERJ 12, DETRAN 9, SEEDUC 9, SEPM 31...) |
| Tempo | busca ~1,1 s, ficha ~0,5 s |

**As 3 falhas têm uma causa só, a sigla:** PESAGRO × PESAGRO-RIO, SETRAM × SETRANS, SECID (extinta) × SEIOP; e, achado da revisão de
UX, o Diário gera "SEE" pelas iniciais onde o SIGA diz "SEEDUC", partindo o resumo de órgãos em dois.
**Decisão provocada:** unificar siglas: a do Diário passa a ser a do SIGA quando o nome casa; `?orgao=` aceita prefixo com hífen; tabela
curta e comentada de órgãos renomeados, só com equivalências confirmadas nos dados.

## Rodada 5 (28/11/2026, depois de `6a6f659` e `9915c03`, publicados com md5 conferido)

- **Contratos com o órgão citado no bloco da triagem: 17 de 18** (antes 17 de 20). PESAGRO 0→6 (prefixo PESAGRO-RIO), SETRAM 0→2
  (equivalência), SEEDUC 9→11 e 7→13 (sigla do Diário unida à do SIGA pelo nome).
- **Uma equivalência foi retirada antes de publicar, por medição em produção:** o programador tinha posto SECID→SEIOP ("Secretaria das
  Cidades, extinta"); o SIGA de produção tem "SECID - SECRETARIA DE ESTADO DAS CIDADES" com 103 contratos de 2022 a 2026. Sem o par, a
  rodada 5 achou 1 contrato da própria SECID para o caso D11 (vindo do Diário, já com a sigla oficial). Unir os dois teria mostrado
  contratos de outro órgão. Regra mantida: equivalência só com evidência nos dados.
- A única falha restante é o D19 (OSS da Saúde): a empresa achada pelo nome pode não ser a da denúncia; contratos de gestão de OSS não
  estão no acervo.
- **Risco operacional:** uma busca recebeu HTTP 503 (D16); repetida duas vezes, 200 em 1,1 s. Provável limite de recursos da hospedagem
  compartilhada durante cargas. Para um produto cedido ao Estado, é argumento a favor da hospedagem própria (`docs/painel-separacao.md`).

**Decisão provocada:** o eixo "achar a empresa e o órgão" está resolvido para a bateria (17 de 18). O próximo ganho não está mais aí,
e sim em responder a alegação: a bateria precisa de casos cujo sinal seja vínculo, sócio em comum, empresa recém-aberta e linha do
tempo, e de uma medida de tempo até a conclusão. Próximo passo: ampliar a bateria nesse sentido antes de construir mais.

## Bateria 2: a ficha responde à alegação? (28/11/2026)

**Método:** 23 casos reais sorteados em produção, com semente fixa (`dados/triagem/sinais.jsonl`, fora do Git), por sinal: vínculo ou
sócio em comum (5), recém-aberta (3), sanção vigente (3), sucessão (2), situação irregular (2), doação eleitoral (2), saída de sócio
até 180 dias depois de uma sanção (2), e 4 alegações FALSAS que os dados desmentem (2 de "recém-aberta" contra empresa antiga, 2 de
"mesmo dono" contra empresa sem vínculo). `tools/medir_sinais.php` abre cada ficha e mede onde a evidência aparece: no bloco "Para a
triagem" (topo), só mais abaixo (posição relativa na página, aproximação do tempo até a conclusão) ou em lugar nenhum.

| Alegação | No bloco "Para a triagem" | Só mais abaixo |
|---|---|---|
| Sanção vigente | 3 de 3 | — |
| Alegação falsa (descartar) | 4 de 4 (abertura; "nenhum vínculo") | — |
| Situação irregular, recém-aberta | 0 de 5 → **5 de 5** com `c55df95` | — |
| Vínculo, sócio em comum, sucessão | só a contagem, sem "com quem" | 7 de 7, a 5%–21% da página |
| Doação eleitoral | não aparece | 2 de 2, até 56% da página |
| Saída de sócio depois de sanção | não aparece | 2 de 2, a 33%–35% (linha do tempo) |

**Defeito achado e corrigido (`c55df95`):** empresa só no SIGA aparecia no bloco com "sem cadastro da Receita carregado" enquanto
o fator recém-aberta, na mesma ficha, citava a abertura: o bloco lia o cadastro só da ficha do Diário. Prova nova, que falha sem a
correção (conferido sabotando).
**Decisão provocada:** o bloco passa a listar os indícios pelo nome e "com quem" (só pessoa jurídica), a doação e a coincidência
na linha do tempo; pedido à sessão de UX, dona do bloco. Depois, rodar a bateria 2 de novo.

**Ficam para depois, pela ordem do que a medição mostrou:** sanção de empresa fora do acervo (busca no CEIS/CNEP mesmo sem contrato);
OSS e contratos de gestão; sócio servidor sem CPF (depende de base com CPF parcial, não confirmada).

## Rodada TCE (11/12/2026): casos de outro órgão de controle

Primeiros casos que não vêm da CGE-RJ: `dados/triagem/bateria-tce.csv` (fora do Git), tirados do Acórdão 083874/2024-PLEN do
TCE-RJ (processo 112.728-7/24) e de uma cautelar citada nele. São **cautelares, sem mérito julgado**: indício apurado, não condenação.
Os dois casos municipais citados no acórdão (Câmara de Itaboraí, Prefeitura de São João de Meriti) ficaram fora: o acervo é estadual.

**Defeito achado antes da medição:** `tools/medir_triagem.php` ainda batia em `doerj.rio`, que hoje responde 301 em `/painel`
para `lupalegal.rio`. A primeira execução devolveu 301 em tudo e zero empresas, sem erro. Corrigido o endereço base. 301 não é resposta.

| Caso | Busca | Ficha |
|---|---|---|
| T01 Empresa P (SEIOP, contrato 054/2022, asfalto fino) | "empresa p": 1º lugar; "empresa p asfalto campos": nenhum nome igual | 14 contratos com a SEIOP; 4 sanções (multa FAETEC 09/05/2025 no fator) |
| T02 Empresa Q (SEPM, rádios não instalados nos blindados) | "empresa q": 1 resultado, a empresa; com "blindado": nenhum nome igual | 11 contratos com a SEPM; impedimento pela própria SEPM em 28/04/2023; Receita: inapta desde 06/07/2026 |

O gabarito de T02 (raiz 33101177) saiu do acervo, não do acórdão: razão social idêntica e contratos com a SEPM.
As duas falhas de busca têm a mesma causa: termo da denúncia que não está no nome ("asfalto", "blindado") zera o resultado.
Achado do TCE é de execução (medição, entrega), que nenhum fator do painel mede; o que a ficha entrega é o contrato com o órgão e a sanção.

### Rodada TCE ampliada (11/12/2026): 15 casos da Pesquisa Textual

Casos T03 a T15 garimpados na base de **votos** da API do TCE-RJ (`docs/tcerj-pesquisa-textual.md`): busca por termos de medida
contra contratada ("tutela provisória abstenha pagamentos CNPJ", "sobrepreço CNPJ comunicação empresa", "superfaturamento CNPJ
empresa contratada"), só órgãos estaduais, só quando o trecho do voto mostra a medida contra a empresa (abstenção ou retenção de
pagamento, tomada de contas com débito, citação). Ficaram fora representações em que a empresa é a autora (licitante reclamando
do edital), o Banco Master (investimento, não fornecedor) e a Litorânea, que já está na bateria. A denúncia de cada caso só diz o que
o trecho do voto sustenta; as alegações que passavam disso foram cortadas antes da execução.

| Medida | Resultado |
|---|---|
| Empresa achada em 1º lugar no primeiro termo | 14 de 15 |
| Fora do acervo | 1: JVA Serviços Médicos (SAMU, SES), nem pelo CNPJ |
| Contrato com o órgão citado visível na ficha | 14 de 14 achadas |
| Ficha com alguma sanção | 5 de 14; nenhuma é a medida do TCE-RJ |
| Segundo termo com palavra fora do nome ("samu", "turismo", "der") | 10 de 15 voltam "nenhum nome igual" |

- **A medida do TCE-RJ não aparece em ficha nenhuma.** Retenção de pagamento, tomada de contas e débito ficam fora da base de
  sanções (o `docs/ceis.md` já dizia que sanção do TCE-RJ não entra). É a lacuna que esta rodada mede: o triador acha a empresa e o
  contrato, mas não sabe que o Tribunal já mandou suspender o pagamento.
- **A falha do termo com palavra fora do nome se confirma** em escala (10 de 15). Mesma causa da rodada TCE anterior.
- **Erro de montagem, não do painel:** a Fundação Saúde é `FSERJ` no painel; com `FS` três casos davam zero contratos com o órgão.
- **Gabarito tirado do acervo, não do voto:** T02 (Empresa Q) e T14 (Disk Med Pádua), por razão social idêntica.
- A coleta usa um script de rascunho (fora do repositório); 4 páginas de 50 por termo, 2 s entre chamadas, sem bloqueio observado.
