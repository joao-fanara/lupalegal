# Foto datada do SIGA: teste isolado (proposta, 22/12/2026)

**Pergunta:** o que o arquivo de contratos do SIGA mostrava num dia do passado? Hoje não há como responder: a fonte reescreve o `CONTRATOS.zip`
no lugar, a carga diária apaga e regrava `siga_contrato`, e `siga_contrato_visto` guarda só quando o código apareceu, não o valor.
Sem isso, os [gabaritos](gabaritos-metodologia.md) que dependem do SIGA ficam `inconclusivo`.

**Situação:** ferramenta e testes prontos, **fora do cron, sem banco e sem produção**. Ligar é decisão do usuário.

## Como funciona

`tools/siga_foto.py` recebe um zip já baixado e grava, numa pasta fora do Git, um CSV compactado e uma linha no `indice.jsonl`.

- **A data que vale é a da captura**, em UTC. A `data_extracao` escrita no arquivo é a fonte falando de si; fica anotada, sem valer de prova.
- **Nada é sobrescrito.** Captura com data anterior à última é recusada: foto retroativa não prova nada. A leitura confere o hash.
- **Arquivo parado** ganha linha no índice, sem duplicar o conteúdo: prova que a fonte ainda mostrava aquilo.
- **Antes da primeira foto, a resposta é "inconclusivo"**, nunca "sem sinal".
- **Privacidade:** usa a leitura da carga oficial, que já exclui pessoa física, e deixa de fora nome do fornecedor e objeto, onde pode haver CPF.

Comparei com `csv-diff` e `git-history` (simonw, ambos Apache-2.0): o segundo guarda versões no Git, o que aqui poria arquivo com dado pessoal num
repositório público; o primeiro só compara. A biblioteca padrão resolve sem dependência nova.

## O que o teste com arquivos reais mostrou

Extrações de 25/11 e 22/12/2026, já baixadas, numa pasta temporária. As datas de captura foram informadas à mão: **servem ao teste, não são prova**.

| Medida | Resultado |
|---|---|
| Contratos com CNPJ | 127.660 e 128.476 |
| Tamanho | zip de 23 MB vira foto de 3,6 MB; cerca de 0,9 GB por ano, com 250 fotos |
| Tempo | cerca de 8 segundos por foto |
| Contratos datados até 07/09/2026 | os mesmos 125.269 nas duas; 143 mudaram de situação, 135 de valor, 182 de tipo de aquisição, 73 de nome da unidade |
| Concentração, no corte de 25/11 | 188 ocorrências nas duas; a única diferença é a grafia do nome de uma unidade |

Com uma cópia pública de 23/06/2022, a diferença cresce. Concentração calculada naquele corte, com a cópia da época e com o arquivo de hoje:

| Contratos de | Cópia de 2022 | Arquivo de hoje | Iguais |
|---|---|---|---|
| 2022 | 16 | 14 | 8 |
| 2021 | 10 | 10 | 7 |
| 2020 | 11 | 11 | 10 |
| todos os anos | 78 | 112 | 64 |

**Leitura:** em poucas semanas o arquivo quase não altera esse sinal; em anos, altera muito. Parte da diferença é só mudança de nome de
unidade. O arquivo de hoje não serve de prova do que se via antes. Nessas duas tabelas, a concentração foi recalculada por script que repete a regra.

## O detector de verdade sobre a foto

`tests/provar_siga_foto.py` carrega o arquivo do dia e a foto em dois bancos descartáveis e roda `Empresas::fatoresSiga` nos dois. Arquivo e foto de 22/12/2026:

| Sinal | Com o arquivo | Com a foto | Iguais |
|---|---|---|---|
| Concentração | 189 | 189 | 189 |
| Escalada | 114 | 114 | 114 |
| Fracionamento | 102 | 0 | a foto não reproduz: o sinal lê o objeto |
| Fornecedor heterogêneo | 43 | 0 | a foto não reproduz: o sinal lê o objeto |

Um caso inventado prova o contrário: valor preenchido depois do corte faz o arquivo de hoje disparar no passado, e a foto da época, não. **Zero na foto para os dois
últimos sinais não é ausência de sinal; é não mensurável.**

## Capturas reais

| Nº | Capturado em (UTC) | Arquivo na fonte | Contratos | SHA-256 da foto |
|---|---|---|---|---|
| 1 | 22/12/2026, 23:40:45 | 22/12/2026, 06:29:24 | 128.476 | `5cd8489d8d461ef11cf611f2290117395d3e5c52d2b3cf18f65ee7707e98ea3d` |
| 2 | 23/12/2026, 14:17:16 | 23/12/2026, 06:30:50 | 128.500 | `c92f7655654d49e239163fb8bffe031a3ae6b5c032414eef145aa11958f7baed` |
| 3 | 24/12/2026, 14:22:33 | 24/12/2026, 06:29:47 | 128.578 | `56ba7cbd7cbe4d3006b17258b64e97f808272424f501d15f651e4f90f51565ec` |

O hash fica no Git para que a data não dependa só do nosso índice. A foto fica fora dele.

### Da captura 1 para a 2

| Medida | Resultado |
|---|---|
| Contratos | 24 entraram, todos datados de 22/12/2026; nenhum saiu |
| Contratos alterados | 71: situação em 60, fim da vigência em 42, início em 36, valor total em 7, processo, tipo de aquisição e emergencial em 1 cada |
| Valor pago | nenhuma mudança; os 24 novos vieram sem ele |
| Detector, arquivo x foto de 23/12 | concentração 189 e 189, escalada 114 e 114, todas iguais |
| Detector, foto 1 x foto 2, ambas no corte de 22/12 | escalada: as mesmas 114. Concentração: 189 nas duas, das mesmas 140 empresas; em 5, mudou o total ou o percentual |

**Leitura:** de um dia para o outro, nenhuma empresa entrou nem saiu dos dois sinais, mas os números mudaram, inclusive em contratos de 2025. Quem citar percentual ou
total precisa dizer de qual captura ele veio. A foto 1 não traz os contratos datados do próprio dia 22: eles só apareceram na fonte no dia seguinte.

### Da captura 2 para a 3

| Medida | Resultado |
|---|---|
| Contratos | 79 entraram, todos datados de 23/12/2026; 1 saiu, o primeiro caso desde a captura 1 |
| Contratos alterados | 54: situação em 48, início e fim da vigência em 33 cada, valor total em 3, processo e tipo de aquisição em 1 cada |
| Valor pago | nenhuma mudança; os 79 novos vieram sem ele |
| Sinais, arquivo x foto de 24/12 | concentração 189 e 189, escalada 114 e 114, todas iguais |
| Sinais, foto 2 x foto 3, ambas no corte de 23/12 | escalada: as mesmas 114. Concentração: 189 nas duas, das mesmas 140 empresas; em 3, mudou o total ou o percentual |

**O contrato que saiu** estava em aberto e era de dezembro de 2026. Entre os 79 novos há um com o mesmo processo, fornecedor e valor, sob outro código. Isso é
compatível com recadastro, não com contrato apagado; a fonte não explica o motivo. Quem comparar fotos só pelo código contaria uma saída e uma entrada.

**Como foi medido:** sem banco. As regras dos dois sinais foram refeitas em memória por script fora do repositório. Nas capturas 1 e 2, a conta deu o mesmo que o
detector de verdade tinha dado. Na captura 3, o detector de verdade não rodou.

## Limites

- **Não recupera o passado.** Só prova a partir da primeira captura real.
- O índice é declaração nossa. Para terceiros, a prova fica mais forte com o hash da foto registrado fora do servidor.
- Sem nome e sem objeto, a foto reproduz concentração e escalada. Fracionamento e fornecedor heterogêneo continuam sem reprodução.
- Uma captura por dia mostra a edição daquela hora. O que a fonte mudar e desfizer entre duas capturas não aparece.
- Arquivo parado ainda não ocorreu numa captura real; essa parte só foi provada com dados inventados.
- Cobre contratos. Itens, licitações, sanções e PNCP ficam fora.
- O valor pago está parado na fonte, com ou sem foto: ver [siga-valor-pago.md](siga-valor-pago.md).

## Etapas e critérios

| Etapa | O que fazer | Passa se | Situação |
|---|---|---|---|
| 1. Isolado | testes com dados inventados e duas extrações reais | hash confere, sem nome nem CPF, corte sem foto dá inconclusivo | feito |
| 2. À mão | cinco dias úteis de captura real, fora do servidor | nenhuma falha; arquivo parado não duplica; tamanho perto de 3,6 MB | 3 de 5 |
| 3. Reprodução | carregar uma foto em banco de teste e rodar o detector de verdade | concentração igual à do banco carregado com o zip do mesmo dia | feito, com as capturas 1 e 2 |
| 4. Decisão | aprovar rotina, pasta, prazo de guarda e registro externo do hash | decisão escrita do usuário | pendente |
| 5. Rotina | um passo no cron depois da carga, sobre o zip já baixado; falha não interrompe a coleta | primeira captura conferida no servidor | depende da 4 |

Reversão da etapa 5: retirar o passo do cron. Nenhuma tabela muda.

```
python3 tools/siga_foto.py guardar CONTRATOS.zip PASTA
python3 tools/siga_foto.py conferir PASTA 2026-12-22
python3 tools/siga_foto.py comparar PASTA 2026-11-25 2026-12-22
```
