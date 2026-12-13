# Teste retroativo da fila de risco (desenho, 09/12/2026)

Pergunta: **a fila acerta mais que o acaso, e mais que simplesmente olhar as maiores fornecedoras?** Hoje não há margem de erro para "irregularidade" porque não há gabarito. Este teste cria um gabarito imperfeito: calcula a fila como ela seria numa data passada e confere quem foi punido depois.

## 1. Rótulos (o que conta como "acertou")

Verificado em produção em 09/12/2026.

| Rótulo | Fonte | Uso | Por quê |
|---|---|---|---|
| R1. Sanção estadual grave (suspensão, impedimento, inidoneidade) efetivada depois da data de corte | `siga_sancao` | **principal** | O SIGA guarda o histórico (531 "Decorrido", 1.025 "Multado", 875 "Advertido", 81 "Vigente"); cerca de 100 empresas sancionadas por ano desde 2012, sem vazio. |
| R2. Qualquer sanção estadual (inclui multa e advertência) | `siga_sancao` | secundário | Mede falha na execução, que é parente de irregularidade, não sinônimo. |
| R3. Sanção federal (CEIS/CNEP) com início depois da data de corte | `sancao_federal` | só com ressalva | **A CGU tira as sanções vencidas**: 385 iniciadas em 2018 contra 7.037 em 2026 na base. Sanção curta antiga desaparece, então o rótulo é viciado para cortes antigos. |
| R4. Tomada de contas especial no Diário citando a empresa | `TomadasContas::daEmpresa` | exploratório | Poucos casos e casamento por nome. |
| R5. Fraude: evento na janela (T, T+24m] de qualquer uma de três fontes, por raiz de CNPJ | a) `siga_sancao` com o **motivo** de fraude (conluio, frustrar licitação, falsificação, inidoneidade, improbidade, Lei 12.846, cartel), exceto "Falha ou fraude na execução do contrato"; o `enquadramento` não conta, porque é o tipo da pena ("art. 87, inc. IV (inidoneidade)") e fazia inexecução virar fraude; b) `responsabilizacao_pj` do Diário, não arquivado nem absolvido; d) `sancao_federal` cujo **dispositivo legal** (início da `fundamentacao`, sem acento, minúscula) é `lei 12846` (qualquer artigo), `lei 8429`, `lei 14133 - art. 155, VIII a XII` ou `lei 8666 - art. 88, II e III`, sem olhar a categoria (o texto da Lei 10.520 art. 7º e da 8.666 art. 87 descreve inexecução e só cita "fraudar"). A fonte c (CGU-PJ) foi descartada em 09/12/2026: a coluna `Entidade` é o órgão público que conduz o processo, não a empresa | **fraude** (decisão do usuário, 09/12/2026) | Medir conluio e direcionamento, que a sanção comum não mede (mede inexecução). Fonte d perde as vencidas (piso). R5b (R5 mais o motivo misto) só em contagem e AUC. Fontes: [fontes-rotulo-fraude](fontes-rotulo-fraude.md); coleta: `tools/doerj_responsabilizacao.py`. Poucos positivos por janela: intervalos largos. |

Todos são **piso**: muita irregularidade nunca vira sanção. Um acerto baixo pode ser rótulo pobre; um acerto alto é evidência real.

## 2. Datas de corte e janela

- Cortes T = 01/01/2022, 01/01/2023 e 01/01/2024; janela de 24 meses depois de cada corte (o último termina em 31/12/2025, com dado completo).
- Universo em T: raízes com contrato no SIGA assinado nos 3 anos anteriores a T, sem natureza de ente público, sem sanção estadual vigente em T.
- Três cortes, e não um, para ver se o resultado é estável ou sorte de um ano.

## 3. O score "como era em T" e o vazamento

O score usa 122 consultas em `app/Empresas.php`. Para o teste, cada fonte é cortada pela própria data:

| Fonte | Corte | Vaza? |
|---|---|---|
| Contratos SIGA (`siga_contrato.data_contratacao`), publicações do Diário (data do ato), licitações e participantes do SIGA (data), PNCP (data) | só registros até T | não |
| Sanções estaduais e federais | só com início até T | não (a federal perde as vencidas, ver R3) |
| Linha do tempo da Receita (`empresa_evento`) | só eventos até T | não |
| Receita atual: capital, natureza, porte, quadro de sócios, vínculos entre empresas | **foto de hoje** | **sim**: uma empresa que abriu filial ou trocou sócio depois de T aparece com o dado novo |
| Revisões humanas do painel (`risco_revisao`) | ignoradas | seriam vazamento direto |

Por isso o teste roda **dois scores**: o **estrito** (só fatores cujas fontes se cortam pela data) e o **completo** (com a foto atual da Receita, marcado como otimista). Se o completo ganhar muito do estrito, o ganho é suspeito de vazamento.

Os fatores de sanção (`sancao_*`) preveem sanção futura por reincidência. Isso é útil para a triagem, mas infla o resultado. O relatório mostra cada score **com e sem** esses fatores.

## 4. Com o que comparar

1. **Acaso**: a taxa de base do rótulo no universo.
2. **Materialidade**: ordenar pelo valor contratado até T. Fornecedora grande tem mais contratos e mais chance de multa só por exposição. **A fila só demonstra valor se ganhar desta ordenação**, não só do acaso.
3. **Número de contratos** até T.

## 5. Medidas

- Precisão no topo (dos 25, 50, 100 e 200 primeiros, quantos foram sancionados), com intervalo de confiança de 95% (Wilson).
- Ganho sobre a taxa de base (lift) e área sob a curva ROC da ordenação inteira.
- Por nível (alto, médio, baixo): taxa do rótulo em cada um.
- **Por fator**: taxa do rótulo entre as empresas com o fator e sem ele, com intervalo. É a primeira medida de quanto cada fator vale de fato. Ela pode informar os pesos, mas mudança de peso continua sendo decisão do usuário.

## 6. Regras contra autoengano

- Os pesos testados são os de hoje (`regras-fp-21`); nada é ajustado olhando o resultado deste teste.
- Se um dia os pesos forem recalibrados com estes números, o corte de 2024 fica reservado e só é olhado no fim, uma vez.
- O resultado vai para `docs/fluxos/medicoes/retroativo-AAAA.json` e para o documento 18 com gráficos, junto com o comando para refazer. Resultado ruim também é publicado.

## 7. Implementação proposta

- `Empresas::riscos()` ganha um modo de corte (`Empresas::comCorte('AAAA-MM-DD', estrito: bool)`), aplicado nas consultas das fontes cortáveis e desligando os fatores de foto atual no modo estrito. Sem corte, o comportamento é exatamente o de hoje, travado por teste (mesmo retrato `regras-fp-21`).
- `tools/teste_retroativo.php` roda no servidor (cerca de 7 s de CPU por score, abaixo do limite de 120 s) e grava só agregados, sem nome de empresa.
- Provas: base de teste com contrato, sanção e evento antes e depois de T, conferindo que nada depois de T entra.

## 8. Limites conhecidos

- Sanção mede punição, não fraude: conluio bem-feito não é punido, e multa por atraso não é corrupção.
- Contrato só da administração direta e indireta que usa o SIGA; o que só sai no Diário entra pelo Diário.
- Os lances do SIGA (coleta em curso) não entram no primeiro teste: ainda não cobrem o passado inteiro.

## 9. Modelo ajustado em 2022 e 2023, conferido em 2024 (desenho, 09/12/2026)

Pergunta: um modelo ajustado com os dados dos cortes de 2022 e 2023 ordena a fraude (R5) e a sanção grave (R1) de 2024 melhor que (i) o número de contratos sozinho, (ii) a fila de hoje e (iii) o acaso, **descontado o volume**? É medição: os pesos que o modelo sugere são proposta para o usuário decidir, e nada entra na fila nem muda `Empresas::riscos`.

**Matriz por empresa.** `php tools/teste_retroativo.php --matriz [--corte AAAA-MM-DD]` imprime JSONL, uma linha por raiz do universo do corte (o mesmo universo, rótulos e `brutos` do teste retroativo; sem `--corte`, um processo por corte, dentro dos 120 s de CPU): `corte`, `faixa`, `n_contratos`, `valor`, os pontos da fila (modo completo e estrito, com e sem a família de sanção), `f` (todos os fatores de `Empresas::PESOS`, 0 ou 1, antes do agrupamento, modo completo), `f_estrito` (o mesmo no estrito, sem a foto atual da Receita), `R1` e `R5`. **Sem raiz, CNPJ nem nome**; mesmo assim é linha por empresa e **não sai do servidor**: o modelo roda lá, e só o JSON agregado volta.

**Modelo** (`tools/modelo_retroativo.py`, Python 3.9, só biblioteca padrão; o servidor não tem numpy). Regressão logística com L2 por Newton (determinística), com intercepto sem penalidade. Variáveis: indicadores dos fatores, `log1p(n_contratos)` e `log1p(valor)`, padronizadas com média e desvio do treino. Fator com menos de 5 positivos-com-fator no treino fica fora (a saída lista quais, por rótulo).

| Modelo | Variáveis |
|---|---|
| A | só volume (`log1p` de contratos e de valor) |
| B | volume e fatores **sem** os de histórico de punição: `sancao_vigente`, `sancao_anterior`, `sancao_outro_ente`, `condenada_lei_12846`, `socio_sancionado`, `sucede_sancionada` (a mesma família de `RT_SANCAO`) |
| C | volume e todos os fatores |

Referências: pontos da fila (com e sem a família de sanção; no `--estrito`, os do modo estrito), número de contratos sozinho e o acaso (taxa de base).

**Separação.** Treino: cortes 2022 e 2023. Teste: 2024, que só é lido depois de tudo ajustado (teste automático: embaralhar rótulos e fila de 2024 não muda lambda, fatores nem coeficientes). Lambda (grade 0,01; 0,1; 1; 10): treina em 2022, mede a AUC em 2023, escolhe o melhor (empate: o menor) e reajusta em 2022 e 2023.

**Medidas em 2024**, por rótulo e por modelo: AUC global com IC por bootstrap (1.000 reamostragens, semente fixa); AUC dentro das faixas de volume (média ponderada pelos pares positivo x negativo, as mesmas faixas e a mesma função que `rt_auc_faixas`, com teste de equivalência contra o PHP); precisão no topo 25, 50, 100 e 200 com Wilson 95%; diferença de AUC entre pares (B-A, C-A, C-B, B-fila sem sanção, C-fila com sanção, B-n_contratos) com IC por bootstrap **pareado** (as mesmas reamostragens). B-A é o ganho dos fatores sobre o volume. Coeficientes de B e C: coeficiente na escala original, razão de chances, coeficiente padronizado e a tradução em pontos (coeficiente ÷ coeficiente do fator de referência × pontos da referência; por padrão a referência é o fator de maior coeficiente, com 30 pontos, o maior peso de hoje; `--ref` e `--pontos-ref` mudam). Só proposta.

**Como rodar** (no servidor; sessão remota fechada mata processo em segundo plano, então use `nohup` ou `tmux`; o JSONL fica em `$TRABALHO` e é apagado no fim):

```
mkdir -p $TRABALHO && cd <raiz>
php tools/teste_retroativo.php --matriz > $TRABALHO/matriz.jsonl
python3 tools/modelo_retroativo.py $TRABALHO/matriz.jsonl > $TRABALHO/modelo.json
python3 tools/modelo_retroativo.py $TRABALHO/matriz.jsonl --estrito > $TRABALHO/modelo-estrito.json
rm $TRABALHO/matriz.jsonl      # só os JSON agregados voltam
```

Limites: poucas dezenas de positivos por corte (intervalos largos); a mesma empresa pode estar nos três cortes (treino e teste não são independentes); o modo completo tem foto atual da Receita (use também `--estrito`); os fatores de histórico são em parte circulares com o rótulo, por isso o modelo B.
