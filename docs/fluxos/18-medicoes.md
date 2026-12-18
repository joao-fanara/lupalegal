# 18 · Medições que decidiram as regras

Os documentos 01 a 17 mostram **como** o painel decide. Este mostra **por quê**: o número medido no banco real ou na fonte pública que levou cada regra a entrar, a mudar ou a ficar de fora. Quem audita pode refazer cada medição pela fonte e pela data indicadas e conferir se a decisão continua de pé.

Leitura dos gráficos: são retratos da data indicada, não números ao vivo. Pesos e regras que mudam o score são decisão do usuário, registrada em `docs/indicios/` (o arquivo de cada medição está na coluna "Registro"). O nível alto exige dois tipos de sinal: nenhum fator novo sobe um caso sozinho.

## 18.1 Resumo das decisões

| Sinal medido | Data | Resultado da medição | Decisão | Registro |
|---|---|---|---|---|
| Prazo de propostas por tipo de objeto (A7) | 08/12/2026 | Serviço comum tem mínimo de 10 dias úteis, não 8; o tipo vem dos itens do PNCP | Regra corrigida (`regras-fp-18`) | `docs/indicios/prazo-curto-servicos.md` |
| Peso do prazo curto | 08/12/2026 | 118 contratos marcados; o fator mede prazo **abaixo da lei**, não prazo curto comparado ao usual | Peso mantido | `docs/indicios/frentes-2026-12-08.md` |
| Capital social contra o maior contrato | 08/12/2026 | 102 sociedades empresárias abaixo de 1% (seção 18.2) | Fator novo `capital_irrisorio`, peso 10 | idem |
| Porte (ME, EPP) contra o valor | 08/12/2026 | 449 acima de 2 vezes o teto, mas o porte é o de hoje | Fora do score | idem |
| Atividade (CNAE) contra o objeto | 08/12/2026 | 1.020 contratos raros, quase todos erro de classificação ou atividade legítima | Fora do score | idem |
| Desconto da compra no PNCP | 08/12/2026 | Valor homologado da compra soma resultados repetidos (seção 18.3) | Fora do score | idem |
| Participantes dos pregões (SIGA) | 08/12/2026 | Fonte aberta com todos os licitantes; 1.053 licitações com concorrentes ligados (seção 18.4) | Fatores `concorrente_ligado_dono` (25), `concorrente_ligado_contato` (contexto) e `proposta_unica` (5), em `regras-fp-20` | idem |
| Empresa aberta depois da publicação (FP 33) | 08/12/2026 | CNPJ errado ligado ao contrato | Vínculo desfeito na coleta | `docs/falsos-positivos.md` |
| Nome com sigla (caso Iebas) | 08/12/2026 | Duas grafias da mesma empresa não casavam no SIGA | Regra das iniciais | `docs/falsos-positivos.md` |
| Proposta igual e isolada contra sanção (lances do SIGA) | 10/12 e 11/12/2026 | Todos os anos: RR R1 2,4 → 1,30 (0,78–2,18) descontados os lotes disputados. O teste só detectaria RR de cerca de 2,1 ou mais: evidência insuficiente, não prova de ausência | Fora do score (decisão do usuário, 10/12/2026) | seção 18.4 |
| Proposta igual e isolada **por par** (lances do SIGA) | 11/12/2026 | Desenho fixado antes de rodar. A empresa empata 1,42 vez mais (1,33–1,53; permutação p 0,0005) quando o parceiro está no lote; o placebo dá 1,03; 724 pares com 3+ empates contra 486 a 524 ao acaso; robusto em 20 de 20 especificações. Supressão de lance: nada | O par é a unidade certa; nada entra no score (segundo estágio, par contra punição, pendente do usuário) | seção 18.4 |
| Par em excesso contra punição (segundo estágio) | 11/12/2026 | Desenho fixado antes. R1 1,23 (0,76–1,99), p 0,16; detectável só 2,0 ou mais. O par placebo (disputa junto, nunca empata) dá 1,47; entre quem empata, concentrar num parceiro dá 0,54 | Evidência insuficiente; fora do score | seção 18.4 |
| Par repetido contra o desconto da licitação (desfecho contínuo) | 11/12/2026 | Desenho fixado antes. Diferença de percentil −3,3 (mais desconto, não menos), p 0,92; detectável 7 pontos. Qualquer empate isolado: −4,7. Placebo e registro de preços em zero | Sem efeito detectável; fora do score. Rótulo de cartel aberto com CNPJ: só a lista de inidôneos do TCU | seção 18.4 |
| Par repetido contra a concentração de vitórias por órgão | 11/12/2026 | Desenho fixado antes. D (HHI das vitórias − HHI das participações) −4,5 pontos de percentil, p 0,97; detectável 7. Par placebo +3,2 | Sem efeito detectável; fora do score | seção 18.4 |
| Rodízio do par repetido dentro do órgão | 11/12/2026 | Desenho fixado antes. Alternância: diferença de z −0,05, p 0,70, detectável 0,26. Exploratório: os dois vencem no órgão em 71% contra 53% do placebo e repartem itens 6,3% contra 2,9% (p 0,0005), talvez só força parecida | Sem rodízio; fora do score | seção 18.4 |
| Divisão das vitórias, com pares de força parecida | 11/12/2026 | Desenho fixado antes. Equilíbrio: 18 pontos brutos caem para +4,2 (p 0,07, detectável 8). Repartição de itens: resíduo de +1,8 ponto (p 0,0005) | Explicado pela força; fora do score | seção 18.4 |
| Benefício fiscal a empresa que doou a eleito (T26) | 18/12/2026 | Desenho fixado antes. 11 de 1.707 beneficiárias com doação a eleito antes do benefício e dentro do mandato; as duas com renúncia declarada têm o mesmo sócio (R$ 52,2 mi somados) | Cartão de doação a eleito (trilha de uso restrito) e filtro em /painel/beneficios, fora do score (decisão do usuário, 18/12/2026) | seção 18.4 (fim) |

## 18.2 Capital social contra o maior contrato

Fonte: Receita Federal (capital social de hoje) e o maior contrato válido de cada empresa no SIGA, contando só contratos de R$ 1 milhão ou mais. Universo: 11.009 empresas com natureza de sociedade empresária, 2.174 delas com contrato de R$ 1 milhão ou mais. Ficam de fora cooperativas, consórcios, empresas públicas e de economia mista, e sociedades de profissionais (naturezas 2232, 2240 e 2321), que operam com capital simbólico.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Empresas com capital abaixo de uma fração do maior contrato"
    x-axis ["abaixo de 0,1%", "abaixo de 1%", "abaixo de 10%"]
    y-axis "empresas" 0 --> 600
    bar [18, 102, 520]
```

Corte escolhido: **1%**. Abaixo de 10% são 520 empresas, muitas para um sinal de capacidade econômica; o edital pode exigir capital de até 10% (Lei 14.133, art. 69, § 4º), mas não é obrigado a exigir. Abaixo de 0,1% sobram 18 e perdem-se casos claros. Exemplo que motivou o fator: capital de R$ 20 mil e um contrato de R$ 59,4 milhões em abril de 2020.

Limites conhecidos: o capital é o de hoje, não o da data da proposta, e o valor do SIGA pode ser o estimado de uma ata ou de um contrato de vários anos. Por isso o fator responde à pergunta B (quem é a empresa) e pede conferência do balanço exigido no edital.

## 18.3 Desconto da compra no PNCP: por que ficou de fora

Fonte: compras do Estado no PNCP com valor estimado e valor homologado maiores que zero (4.780 de 6.301).

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Desconto do homologado sobre o estimado (compras)"
    x-axis ["acima", "zero", "0-1%", "1-5%", "5-25%", "25-50%", "50-75%", "75%+"]
    y-axis "compras" 0 --> 1700
    bar [97, 294, 257, 328, 1409, 1557, 670, 168]
```

"Acima" é o homologado maior que o estimado; "zero" é o homologado igual ao estimado. As duas pontas pareciam sinais (preço acima do estimado; nenhum desconto). A conferência item a item derrubou as duas:

- **Acima do estimado:** numa compra de exames de laboratório o homologado aparecia 54% acima do estimado. O item único tinha **dois resultados**: o vencedor e, meses depois, o segundo colocado convocado pelo mesmo preço (art. 90, § 2º). O PNCP somou os dois. O preço real ficou 23% **abaixo** do estimado.
- **Desconto zero:** 152 das 294 são registro de preços, e medicamento tem preço tabelado. Desconto zero tem explicação legítima frequente.

Conclusão: o valor homologado da compra inteira não é preço. Um sinal de preço só é possível item a item, e o SIGA (seção 18.4) já traz o preço ofertado por cada licitante.

## 18.4 Participantes dos pregões do SIGA

Fonte: `EDITAIS_E_LICITACOES.zip` do Portal de Compras do RJ (aberto, atualizado todo dia), arquivo `PARTICIPANTES.CSV`: 902.123 propostas de 2009 a 2026, com CNPJ, preço ofertado e vencedor de cada item. Medido em 08/12/2026.

### Itens com um só participante

Contados os itens de pregão homologados, por ano de publicação.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Itens de pregão com um só participante (%)"
    x-axis [2010, 2011, 2012, 2013, 2014, 2015, 2016, 2017, 2018, 2019, 2020, 2021, 2022, 2023, 2024, 2025, 2026]
    y-axis "% dos itens homologados" 0 --> 30
    line [14.4, 12.5, 13.9, 15.4, 11.6, 10.1, 25.7, 22.9, 18.5, 18.4, 18.3, 22.1, 23.6, 12.7, 13.5, 15.4, 13.4]
```

Entre 10% e 26% conforme o ano; nas dispensas eletrônicas, de 19% a 30%. Por ser comum, a proposta única entra com peso baixo (5) e serve sobretudo para somar com outros sinais.

### Concorrentes ligados no mesmo item

Pares de empresas com vínculo (sócio, sociedade, endereço, telefone ou e-mail; ver o documento 17) que disputaram o mesmo item. Desde 09/12/2026 os vínculos cobrem também quem só participou de licitação (21.987 CNPJs, 5.964 vínculos); antes, só as contratadas (844 licitações).

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Itens disputados por empresas ligadas, por tipo de vínculo"
    x-axis ["telefone", "endereço", "sócio", "e-mail", "sociedade"]
    y-axis "itens" 0 --> 6500
    bar [5916, 1977, 1724, 449, 33]
```

```mermaid
%%{init: {"themeVariables": {"pie1": "#b3261e", "pie2": "#9aa5b1", "pieOpacity": "1"}}}%%
pie showData
    title 1.053 licitações com concorrentes ligados
    "uma das ligadas venceu" : 364
    "nenhuma das ligadas venceu" : 689
```

Telefone e endereço dominam, e são os vínculos mais fracos: escritório de contabilidade e telefone de contador geram coincidência. Por isso o peso é **25 para sócio ou sociedade em comum** e **10 para contato**, e o contato só pontua depois da conferência de uma amostra.

### Efeito na publicação (09/12/2026, `regras-fp-20`)

| Fator | Empresas | Contratos |
|---|---|---|
| `concorrente_ligado_dono` (25) | 83 | 59 |
| `concorrente_ligado_contato` (contexto, peso 0) | 61 | 8 |
| `proposta_unica` (5) | — | 2.039 |

Empresas em nível alto passaram de 18 para 27 e em médio de 363 para 415. Retratos antes e depois em `docs/fluxos/retratos/regras-fp-19.json` e `regras-fp-20.json`. No topo do contato aparecem operadoras de telefonia com endereço em comum: é o motivo de o contato seguir com peso 0 até a conferência de amostra.

### Conferência do vínculo por contato (09/12/2026)

Os 61 casos de `concorrente_ligado_contato` (44 pares distintos) foram conferidos com o detalhe do vínculo (endereço, telefone ou e-mail) e o nome das duas empresas.

```mermaid
%%{init: {"themeVariables": {"pie1": "#b3261e", "pie2": "#9aa5b1", "pie3": "#e8c547", "pieOpacity": "1"}}}%%
pie showData
    title 44 pares ligados só por contato
    "sinal forte (mesma sala, e-mail do mesmo domínio, nomes parecidos)" : 25
    "estrutural (grandes S.A., estatal, montadoras no mesmo porto)" : 10
    "incerto" : 9
```

O ruído se concentra em sociedades anônimas e entes estatais (operadoras de telefonia, bancos, seguradoras, locadoras de veículos que se fundiram). Excluindo pares em que uma das duas é S.A. (naturezas 2046 e 2054), empresa pública, economia mista ou ente público, ficam 45 das 61 empresas. Com peso 10, cerca de 10 mudariam de nível (9 de baixo para médio). Continua de fora um caso estrutural de duas montadoras no mesmo endereço portuário. Decisão do usuário (09/12/2026): peso 10, em `regras-fp-21`, com quatro travas: sem S.A. e estatais, sem capital de R$ 100 milhões ou mais, sem sócio que não é dono nas duas, e no mesmo grupo de `contato_mesmo_orgao` (o mesmo vínculo conta uma vez só).

| Na publicação de regras-fp-21 | regras-fp-20 | regras-fp-21 |
|---|---|---|
| Empresas em nível alto / médio | 27 / 415 | 28 / 419 |
| Contratos em nível alto / médio | 253 / 668 | 253 / 674 |
| Empresas / contratos com `concorrente_ligado_contato` | 61 / 8 | 67 / 94 |
| Empresas em que `contato_mesmo_orgao` conta | 574 | 543 |

O universo cresceu no mesmo dia (2.767 → 2.793 empresas), então parte da diferença é dado novo. Os 88 contratos a mais na lista são os que só tinham este fator: com peso 0 ficavam fora, agora entram em nível baixo. Precisão estimada pela amostra: perto de 70%; a seção seguinte mede se os lances do SIGA separam o vínculo real do coincidente.

### Piloto dos lances do SIGA (09/12/2026)

A página de detalhe de cada licitação no Portal de Compras (`/EditaisLicitacoes/detalhar.action?idLic=N`) traz, sem CAPTCHA, as propostas de preço, a etapa de lances e a classificação final. Só o download dos anexos em lote pede CAPTCHA. Não há arquivo em massa com os lances.

O piloto baixou as 415 licitações em que os pares da conferência acima disputaram juntos (37 MB, pausa de 3 s entre páginas). Para cada lote com 3 ou mais participantes, mediu o comportamento do par e o de todos os outros pares de concorrentes no mesmo lote, que servem de controle (168.643 combinações de par e lote, 20.898 pares).

O que separa vínculo real de coincidência é a **proposta igual e isolada**: as duas oferecem o mesmo valor, nenhum outro participante oferece esse valor, e o concorrente mais próximo está a mais de 2% dele. A versão sem a distância de 2% engana: em lotes de alimentos, todos ofertam a centavos do preço de referência, e o empate é quase acaso.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Pares com ao menos um lote de proposta igual e isolada (%)"
    x-axis ["Controle (não ligados)", "Ligados: forte", "Ligados: incerto", "Ligados: estrutural"]
    y-axis "% dos pares" 0 --> 35
    bar [0.4, 30, 0, 14]
```

| Grupo | Pares | Com proposta igual e isolada | Por combinação de par e lote |
|---|---|---|---|
| Controle (concorrentes não ligados nos mesmos lotes) | 20.898 | 76 (0,4%) | 0,073% |
| Ligados por contato, sinal forte | 20 | 6 (30%) | 1% a 100% |
| Ligados por contato, incertos | 7 | 0 | 0 |
| Ligados por contato, estruturais | 7 | 1 (par só de sócio, já fora em `regras-fp-21`) | 25% |

As regras, com o identificador do catálogo e um teste de mesmo identificador em `tests/provar_contratacoes.php` (o `tests/test_fluxos.py` falha se uma regra LAN ficar sem teste):

| Regra | O que diz | Por quê |
|---|---|---|
| LAN-01 | Só lotes com 3 ou mais fornecedores distintos. Contam o participante sem empresa casada e o desclassificado | Com 2 não há terceiro para dizer se o empate é isolado. Perde conluio em mercado concentrado; não inventa |
| LAN-02 | A mesma empresa com mais de uma proposta no lote: vale a menor | Era regra só do código até 11/12/2026. Quase não ocorre com valores diferentes (seção "Checagens baratas do parecer") |
| LAN-03 | Exatamente duas empresas no valor, com raízes diferentes e casadas; valor maior que zero | Três ou mais no mesmo valor costuma ser preço de tabela. Também era regra só do código. Pode perder cartel de três (k = 3 entra na grade da medição por par) |
| LAN-04 | Todos os outros a mais de 2% do valor | Em lote de alimentos todos ofertam a centavos da referência |

Medidas que **não** separam: "só uma das duas deu lance" (controle 47%, ligados 31% a 40%), "nenhuma deu lance" (controle 19%) e "uma parada enquanto a outra vence" (controle 3%, ligados fortes 0% na mediana).

Leitura:

- Como trava do fator de contato, a proposta igual e isolada aumentaria muito a precisão, mas cobre só 6 dos 20 pares fortes. Serve melhor como reforço.
- No controle, 15 pares **sem vínculo na Receita** repetem proposta igual e isolada em 2 ou mais lotes (um deles em 8 de 9 lotes). Ou seja, os lances acham grupos que a Receita não liga.
- Limite: o piloto cobre só lotes em que pares da amostra disputaram, então não é amostra do universo. A coleta completa são 32.603 licitações eletrônicas (cerca de 27 horas a 3 s por página, em partes).

Decisão sobre coleta e fator: pendente do usuário.

### Teste retroativo da fila (09/12/2026, `regras-fp-21`)

Desenho: `docs/indicios/teste-retroativo.md`. Resultado completo: `docs/fluxos/medicoes/retroativo-2026-12-09.json` (só agregados). A fila foi recalculada como era em 01/01/2022, 2023 e 2024, e conferida contra sanções estaduais graves do SIGA (R1: suspensão, impedimento, inidoneidade) nos 24 meses seguintes. Taxa de base: 1,2% a 1,5% das empresas.

**Resumo: a fila ordena melhor que o acaso, mas não melhor que ordenar pelo número de contratos.** Sem os fatores de sanção (reincidência), fica perto do acaso.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Área sob a curva ROC (0,5 = acaso), rótulo R1"
    x-axis ["Fila estrita", "Fila estrita sem sanção", "Fila completa", "Valor contratado", "Número de contratos"]
    y-axis "AUC (média dos 3 cortes)" 0.5 --> 0.8
    bar [0.640, 0.574, 0.633, 0.727, 0.732]
```

| Corte | Empresas | Sancionadas depois | Fila estrita: acertos nos 25 / 200 primeiros | Número de contratos: 25 / 200 | AUC fila estrita / sem sanção / nº de contratos |
|---|---|---|---|---|---|
| 01/01/2022 | 3.565 | 46 | 3,8 / 8,8 | 4 / 12 | 0,645 / 0,592 / 0,737 |
| 01/01/2023 | 3.870 | 47 | 0,6 / 4,6 | 4 / 13 | 0,602 / 0,556 / 0,723 |
| 01/01/2024 | 4.425 | 64 | 0,3 / 9,2 | 2 / 13 | 0,672 / 0,575 / 0,736 |

Por fator (modo estrito, três cortes somados; a mesma empresa pode aparecer em mais de um corte, então os intervalos são otimistas):

| Fator | Com o fator: sancionadas | Sem o fator | Ganho |
|---|---|---|---|
| `sancao_vigente` | 3 de 14 (21%) | 1,3% | 16,5 |
| `cnpj_divergente` | 9 de 57 (16%) | 1,3% | 12,6 |
| `heterogeneo` | 14 de 113 (12%) | 1,2% | 10,2 |
| `sancao_anterior` | 39 de 546 (7%) | 1,0% | 6,8 |
| `valor_alto` | 39 de 578 (7%) | 1,0% | 6,5 |
| `escalada` | 10 de 158 (6%) | 1,3% | 5,0 |
| `concentracao`, `dispensa_em_serie`, `recem_aberta`, `fracionamento` | 2% a 3% | 1,3% | 1,4 a 2,1 |
| `situacao`, `sancao_outro_ente`, `condenada_lei_12846` | 0 | 1,3% | — |

No modo completo (foto atual da Receita, sujeito a vazamento): `concorrente_ligado_contato` 14 de 94 (15%, ganho 12); `concorrente_ligado_dono` 5 de 103 (ganho 3,8); `capital_irrisorio` 0 de 98; `contato_mesmo_orgao` e `socio_mesmo_orgao` ganho 1,3 a 1,6.

Leitura e limites:

- **Exposição confunde tudo**: quem tem mais contratos tem mais chance de ser multado ou suspenso por inexecução. Vários fatores com ganho alto (`valor_alto`, `heterogeneo`, `escalada`) andam junto com volume. O próximo passo é medir cada fator **dentro de faixas de número de contratos**, para ver o que sobra além do volume.
- O rótulo R1 é, na maior parte, punição por inexecução, não por fraude ou conluio. Fatores de conluio (vínculos, fracionamento) podem estar certos e mesmo assim não aparecer aqui.
- Em datas passadas a fila era muito menor (em 2023, 2 empresas em nível alto e 42 em médio), porque parte das fontes (participantes, vínculos) só existe hoje.
- Nenhum peso foi mudado por este resultado. Mudança de peso é decisão do usuário, e o corte de 2024 fica reservado para conferir qualquer recalibração.

### Teste retroativo descontado o volume (09/12/2026)

Mesmo teste, agora comparando empresas de **volume parecido**: faixas de número de contratos até a data de corte (1, 2–3, 4–9, 10–29, 30+), com razão de risco de Mantel-Haenszel por fator e área sob a curva dentro das faixas. Resultado no mesmo arquivo `docs/fluxos/medicoes/retroativo-2026-12-09.json` (chaves `faixas_volume`, `estratificado`, `auc_dentro_das_faixas`, `combinado`, `estratificado_somado`).

**Resumo: descontado o volume, a fila quase não ordena as sanções estaduais futuras.** Entre empresas de volume parecido, a fila sem os fatores de sanção tem AUC entre 0,50 e 0,54, o mesmo que o acaso. Somar a fila ao número de contratos melhora o acerto em no máximo 0,02.

| Corte | AUC dentro das faixas: fila estrita / sem sanção | Número de contratos sozinho | Número de contratos + fila |
|---|---|---|---|
| 01/01/2022 | 0,574 / 0,542 | 0,737 | 0,750 |
| 01/01/2023 | 0,526 / 0,503 | 0,723 | 0,725 |
| 01/01/2024 | 0,605 / 0,498 | 0,736 | 0,754 |

Razão de risco por fator, descontado o volume (R1, três cortes somados, intervalo otimista porque a mesma empresa aparece em mais de um corte):

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Razão de risco descontado o volume (1 = sem efeito), rótulo R1"
    x-axis ["sanção vigente", "ligado por contato*", "CNPJ divergente", "sanção anterior", "heterogêneo", "valor alto", "escalada", "recém-aberta", "concentração", "dispensa em série", "fracionamento"]
    y-axis "razão de risco" 0 --> 10
    bar [9.49, 5.64, 3.80, 3.02, 2.64, 2.25, 1.66, 1.66, 1.03, 0.52, 0.37]
```

\* modo completo, com a foto atual da Receita.

| Grupo | Fatores | Razão de risco (IC 95%) |
|---|---|---|
| Separam, descontado o volume | `sancao_vigente`, `concorrente_ligado_contato`, `cnpj_divergente`, `sancao_anterior`, `heterogeneo`, `valor_alto` | 9,5 (3,6–25); 5,6 (3,4–9,3); 3,8 (2,0–7,2); 3,0 (2,1–4,3); 2,6 (1,5–4,7); 2,3 (1,6–3,3) |
| Sem efeito claro (intervalo inclui 1) | `escalada`, `recem_aberta`, `concentracao`, `concorrente_ligado_dono`, `socio_mesmo_orgao`, `contato_mesmo_orgao`, `valor_medio` | 0,7 a 1,7 |
| **Efeito invertido** | `fracionamento` | 0,37 (0,12–1,16) em R1; 0,35 (0,16–0,78) em R2 |
| Poucos casos para medir | `servidor*`, `situacao`, `condenada_lei_12846`, `capital_irrisorio`, `sucessao` (R1) | — |

Leitura:

- O rótulo é sanção estadual, quase sempre por **inexecução**. Os fatores que acertam são os de histórico (sanção anterior ou vigente) e os de cadastro confuso (CNPJ divergente, objeto heterogêneo), além do vínculo por contato com concorrente.
- `fracionamento` aponta para empresas **menos** punidas depois: fornecedoras de dispensas pequenas raramente passam por processo de sanção. Isso não prova que o fator esteja errado como sinal de fraude; mostra que este rótulo não mede fraude em compra direta.
- Para medir os fatores de conluio e direcionamento é preciso um rótulo de **fraude**, não de inexecução: decisões de tribunal de contas, ações de improbidade, acordos de leniência, operações policiais. Nenhum deles está hoje na base.
- Nenhum peso foi mudado.

### Teste retroativo com rótulo de fraude, R5 (09/12/2026)

O rótulo R5 marca a empresa que, nos 24 meses depois do corte, recebeu: (a) sanção do SIGA cujo **motivo** é fraude, conluio, frustração da licitação, comportamento inidôneo, documento falso ou improbidade (fica fora "Falha ou fraude na execução do contrato", que mistura inexecução); (b) processo de responsabilização da Lei 12.846 publicado no Diário, com CNPJ no texto e sem arquivamento; (d) CEIS/CNEP pelos dispositivos de fraude (Lei 12.846, Lei 8.429, Lei 14.133 art. 155, VIII a XII, Lei 8.666 art. 88, II e III). Fontes e o que ficou de fora em `docs/indicios/fontes-rotulo-fraude.md`. Resultado em `docs/fluxos/medicoes/retroativo-r5-2026-12-09.json`.

Duas versões do rótulo foram descartadas antes desta: o CGU-PJ não identifica a empresa (a coluna `Entidade` é o órgão), e a primeira regra lia o tipo da pena e o texto da lei, o que trazia inexecução para dentro do rótulo (cerca de 3 mil sanções federais).

| Corte | Empresas | Positivos R5 (a / b / d) | AUC dentro das faixas: valor contratado | Fila completa / sem sanção |
|---|---|---|---|---|
| 01/01/2022 | 3.565 | 29 (21 / 5 / 6) | 0,731 | 0,551 / 0,530 |
| 01/01/2023 | 3.870 | 37 (23 / 6 / 10) | 0,687 | 0,553 / 0,526 |
| 01/01/2024 | 4.425 | 36 (20 / 8 / 10) | 0,632 | 0,654 / 0,516 |

**A fila, como soma de pontos, continua sem ordenar a fraude futura entre empresas de volume parecido** (0,52 a 0,53 sem os fatores de sanção). Mas, fator a fator, o retrato muda em relação ao rótulo de inexecução:

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Razão de risco descontado o volume (1 = sem efeito), rótulo R5 de fraude"
    x-axis ["sanção vigente", "condenada 12.846", "sucede sancionada", "CNPJ divergente", "ligado por contato*", "capital irrisório*", "sanção anterior", "ligado pelo dono*", "valor alto", "escalada", "heterogêneo", "fracionamento"]
    y-axis "razão de risco" 0 --> 14
    bar [13.80, 10.97, 8.66, 4.41, 4.17, 3.80, 3.57, 3.31, 1.98, 1.81, 1.22, 0.54]
```

\* modo completo, com a foto atual da Receita (pode vazar informação posterior ao corte).

| Grupo | Fatores | Razão de risco R5 (IC 95%) | Em R1 (inexecução) |
|---|---|---|---|
| Histórico de punição | `sancao_vigente`, `condenada_lei_12846`, `sucede_sancionada`, `sancao_anterior` | 13,8 (5,1–37); 11,0 (2,8–43); 8,7 (2,2–34); 3,6 (2,3–5,6) | 9,5; poucos casos; poucos casos; 3,0 |
| Conluio e fachada | `concorrente_ligado_contato`, `concorrente_ligado_dono`, `capital_irrisorio`, `cnpj_divergente` | 4,2 (2,0–8,7); **3,3 (1,5–7,4)**; **3,8 (1,2–11,8)**; 4,4 (2,1–9,2) | 5,6; 1,7 (sem efeito); poucos casos; 3,6 |
| Perdem força | `heterogeneo`, `recem_aberta` | 1,2 (0,5–3,0); 0,5 (0,1–2,2) | 2,6; 1,7 |
| Continua invertido | `fracionamento` | 0,54 (0,18–1,7) | 0,37 |

Leitura:

- Com rótulo de fraude, os fatores de **conluio e fachada** aparecem: `concorrente_ligado_dono` e `capital_irrisorio` não separavam a inexecução e separam a fraude. `heterogeneo` faz o caminho contrário: era sinal de inexecução, não de fraude.
- Os fatores de histórico são em parte circulares: a mesma empresa costuma ter mais de uma punição, e `condenada_lei_12846` vem da mesma fonte que a parte (b) do rótulo, em datas anteriores ao corte.
- São 29 a 37 positivos por corte. Os intervalos são largos, e a soma dos três cortes conta a mesma empresa mais de uma vez. O resultado diz que há sinal nesses fatores, não quanto exatamente.
- A soma de pontos da fila não acompanha os fatores bons porque os fatores sem efeito (ou invertidos) pesam tanto quanto eles. É o argumento para o próximo passo do roteiro: um modelo ajustado nos cortes de 2022 e 2023 e conferido no de 2024.
- Nenhum peso foi mudado.

### Proposta igual e isolada contra sanção, controlada pelos lotes disputados (10/12/2026)

Pergunta: a empresa que teve **proposta igual e isolada** (seção "Piloto dos lances do SIGA") antes do corte é mais sancionada nos 24 meses seguintes? Dados: propostas de todas as 9.220 licitações eletrônicas de 2019–2023 (coleta completa, sem falha), mais as de outros anos já coletadas; 7.899 licitações com propostas. Universo: as empresas do teste retroativo que fizeram ao menos uma proposta antes do corte (1.427, 1.723 e 2.049 nos cortes de 2022, 2023 e 2024). Ferramenta: `php tools/teste_retroativo.php --lances` (commit `cc60268`). Resultado em `docs/fluxos/medicoes/lances-2026-12-10.json`, só agregados.

O confundidor: quem disputa mais lotes tem mais chance de cair num empate isolado só por exposição, e também mais chance de ser punido. Entre as empresas com 100 ou mais lotes disputados, 96% a 99% têm o sinal; entre as de 1 ou 2 lotes, 3% a 5%. Por isso a razão de risco foi medida de dois jeitos, ambos por Mantel-Haenszel: só dentro das faixas de número de contratos (como na rodada parcial) e dentro das faixas de contratos cruzadas com faixas de lotes disputados (1–2, 3–9, 10–29, 30–99, 100+).

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Razão de risco da proposta igual e isolada, 3 cortes somados (1 = sem efeito)"
    x-axis ["R1 sem lotes", "R1 com lotes", "R2 sem lotes", "R2 com lotes", "R5 sem lotes", "R5 com lotes"]
    y-axis "razão de risco" 0 --> 3.5
    bar [2.94, 1.45, 1.36, 0.80, 1.54, 0.64]
```

Fator `igual_isolada` (ao menos um lote). Razão de risco (IC 95%):

| Corte | Rótulo | Só faixas de contratos | Contratos × lotes disputados |
|---|---|---|---|
| 01/01/2022 | R1 (37 positivos) | 1,65 (0,83–3,32) | 0,76 (0,37–1,56) |
| | R2 (101) | 1,05 (0,70–1,59) | 0,60 (0,37–0,98) |
| | R5 (19) | 1,84 (0,75–4,50) | 0,60 (0,20–1,79) |
| 01/01/2023 | R1 (41) | 4,17 (1,86–9,32) | 2,54 (0,90–7,21) |
| | R2 (100) | 1,53 (1,01–2,30) | 1,07 (0,61–1,89) |
| | R5 (29) | 2,14 (0,95–4,81) | 0,84 (0,29–2,45) |
| 01/01/2024 | R1 (60) | 3,53 (1,91–6,56) | 1,79 (0,80–4,01) |
| | R2 (130) | 1,50 (1,07–2,11) | 0,84 (0,52–1,37) |
| | R5 (30) | 1,00 (0,47–2,14) | 0,55 (0,20–1,48) |
| **Somados** | R1 | **2,94 (1,98–4,37)** | **1,45 (0,90–2,32)** |
| | R2 | 1,36 (1,09–1,69) | 0,80 (0,60–1,07) |
| | R5 | 1,54 (0,97–2,45) | 0,64 (0,35–1,18) |

Com o fator em 2 ou mais lotes (`igual_isolada_2`), somados: R1 3,03 (2,05–4,47) → 1,38 (0,83–2,30); R2 1,48 (1,17–1,86) → 0,78 (0,55–1,11); R5 1,82 (1,12–2,94) → 0,75 (0,34–1,66). Só pelas faixas de lotes, sem as de contratos: R1 1,52 (0,96–2,42), R2 0,83, R5 0,79.

Leitura:

- **A maior parte do efeito era exposição.** Descontado o número de lotes disputados, R2 e R5 ficam em 1 ou abaixo, e R1 cai de 2,9 para 1,45, com intervalo que passa por 1. A rodada parcial (8.191 licitações, RR 3,1 para R1 e 1,6 para R5) não tinha esse controle.
- O que sobra em R1 vem dos cortes de 2023 e 2024 (2,5 e 1,8), nenhum com intervalo acima de 1. Não basta para fator de pontuação.
- Limite do controle: na faixa de 100+ lotes quase todas as empresas têm o sinal, então essa faixa quase não tem com quem comparar. O controle é exigente, e um sinal fraco pode ter sido apagado junto com a exposição.
- A soma dos três cortes conta a mesma empresa mais de uma vez: o intervalo somado é otimista.
- O piloto (pares ligados por contato) continua valendo: lá a proposta igual e isolada separa vínculo real de coincidência. O que esta medição diz é que ela, sozinha e por empresa, não antecipa sanção.
- Nenhum peso foi mudado.

Decisão do usuário (10/12/2026): a proposta igual e isolada fica fora do score.

#### Com a coleta de todos os anos (11/12/2026)

A coleta foi refeita para todas as 32.603 licitações eletrônicas do arquivo do SIGA (2009–2026). Em 19.604 delas há propostas; em 12.999 a página veio sem propostas. Nenhuma licitação ficou sem coletar. Agora entram também as propostas de 2011 a 2018 feitas antes de cada corte, e o universo coberto passa de 1.427, 1.723 e 2.049 empresas para **1.728, 1.885 e 2.180**. Mesma ferramenta, mesmos rótulos. O resultado está em `docs/fluxos/medicoes/lances-2026-12-11.json`.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Proposta igual e isolada, contratos × lotes: 10/12 (só 2019–2023) e 11/12 (todos os anos)"
    x-axis ["R1 10/12", "R1 11/12", "R2 10/12", "R2 11/12", "R5 10/12", "R5 11/12"]
    y-axis "razão de risco" 0 --> 2
    bar [1.45, 1.30, 0.80, 0.72, 0.64, 0.83]
```

| Somados, `igual_isolada` | Só faixas de contratos | Contratos × lotes disputados |
|---|---|---|
| R1 | 2,39 (1,59–3,59) | **1,30 (0,78–2,18)** |
| R2 | 1,15 (0,92–1,44) | 0,72 (0,54–0,98) |
| R5 | 1,46 (0,91–2,33) | 0,83 (0,43–1,58) |

Leitura (reescrita em 11/12/2026, depois do parecer externo; a primeira versão dizia que o efeito "some", e isso era forte demais):

- Com mais dados, o resultado de 10/12 se repete: descontada a exposição, R1 fica em 1,30, com intervalo de 0,78 a 2,18.
- **Esse intervalo não descarta um efeito real de 1,4 a 1,6.** O que a medição descarta é um efeito grande.
- **Efeito mínimo detectável.** Com o erro padrão que o próprio intervalo implica, o teste só teria 80% de chance de acusar, a 5%, uma razão de risco de **2,1 ou mais em R1**, 1,5 ou mais em R2 e 2,5 ou mais em R5. (Conta: erro padrão de ln RR = largura do intervalo em log ÷ 3,92; detectável = exp(2,8 × erro padrão).) Como a soma dos cortes conta a mesma empresa mais de uma vez, o erro real é maior, e esses mínimos são otimistas.
- Em R2 a razão fica abaixo de 1 (0,72; 0,54–0,98). Não há mecanismo plausível para o sinal proteger de sanção; a leitura mais provável é o controle degenerado no topo (96% a 99% com o sinal na faixa de 100+ lotes) somado ao acaso de muitas comparações.
- **Por que o sinal continua fora do score:** não porque se provou que ele não antecipa punição, mas porque **a evidência é insuficiente para pontuar**. Um fator de pontuação precisa de efeito demonstrado, e este teste, por empresa e com este rótulo, não tem potência para demonstrar um efeito moderado.
- A crítica de fundo é que o sinal é **de par** (piloto: 30% nos pares ligados contra 0,4% no controle), e a medida por empresa o dilui. A medição por par está na seção "Proposta igual e isolada por par".

A decisão de 10/12 continua de pé, com este motivo. Nenhum peso foi mudado.

#### Checagens baratas do parecer externo (11/12/2026)

O consultor externo (resposta e triagem em `docs/consultoria/2026-12-11-disputa-de-precos-*.md`) levantou pontos que se resolvem com uma consulta. Feitas no banco de produção, só agregados; o resultado está em `docs/fluxos/medicoes/checagens-2026-12-11.json`.

- **Desclassificados entram na contagem do lote (ponto 9).** O coletor lê a proposta e pula o aviso "Desclassificado..." que fica entre o nome e o valor, sem guardar a marca. Numa amostra de 40 páginas do SIGA (sorteio fixo), 4 de 608 propostas (0,7%) eram de desclassificados, e nenhum dos 78 lotes de 3 ou mais cairia para menos de 3 sem eles. O efeito na regra LAN-01 é desprezível.
- **Universo do teste retroativo (ponto 14).** Sai do universo só a empresa com sanção estadual **vigente** na data do corte. Quem já foi punido e cumpriu a pena continua. O dossiê não deixava isso claro; foi corrigido.
- **Intervalo entre o processo e a punição (ponto 16).** O número do processo da sanção estadual traz o ano de abertura (98% das 2.463 sanções de 2012 a 2026). Da abertura à efetivação, em anos:

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Sanções estaduais com efetivação em até 2 anos após a abertura do processo (%)"
    x-axis ["todas (2.415)", "graves (582)", "motivo de fraude (183)"]
    y-axis "%" 0 --> 100
    bar [92, 82, 68]
```

| Sanções | Mediana | 3 em cada 4 até | 9 em cada 10 até |
|---|---|---|---|
| Todas | 1 ano | 1 ano | 2 anos |
| Graves (R1) | 1 ano | 2 anos | 5 anos |
| Motivo de fraude (R5) | 2 anos | 5 anos | 12 anos |

  Leitura: para sanção comum e grave, a janela de 24 meses alcança a maior parte das punições. Para fraude, **um terço** sai mais de 2 anos depois da abertura do processo, e o fato é anterior à abertura. O rótulo R5 com janela de 24 meses perde parte dos casos; uma janela de 36 meses entra como variante quando o teste retroativo for refeito (ponto 16 da triagem).
- **Várias propostas da mesma empresa no lote (ponto 18).** Dos 77.346 lotes com propostas, 327 têm o mesmo nome mais de uma vez. Em 1.492 dos 1.523 casos o valor repetido é igual: a página lista a proposta de novo. Propostas **diferentes** da mesma empresa no mesmo lote são **31 casos**. Não há volume para virar sinal próprio, e a regra LAN-02 quase nunca decide nada.
- **Regras do código fora do documento (ponto 31).** "Vale a menor proposta" e "exatamente duas" agora são LAN-02 e LAN-03, no catálogo e com teste.

### Proposta igual e isolada por par (desenho registrado em 11/12/2026, antes de rodar)

Por que: a crítica central do parecer externo (pontos 3, 7, 11, 12, 22 e 24 da triagem) é que o sinal é **de par** e foi medido **por empresa**, com um controle de exposição que fica degenerado no topo. A pergunta aqui não é "antecipa punição?", e sim uma anterior: **os empates isolados se concentram em pares específicos, além do que explicam o lote e o tamanho de cada empresa?** Se não se concentram, o par não é a unidade certa, e a recoleta com horários (passo 4 da triagem) não se justifica.

Este desenho foi gravado e enviado ao repositório **antes** de qualquer execução. A especificação primária e a regra de decisão não mudam depois de ver o resultado; o que não está aqui é exploratório e sai rotulado assim.

**Dados.** Todas as propostas em `siga_lance` (fase `proposta`), de todos os anos, sem corte de data: esta medição descreve a disputa e não usa sanção, então não há vazamento a evitar. Lotes com 3 ou mais participantes (LAN-01). Empresa = raiz do CNPJ; participante sem raiz conta no lote, mas não forma par.

**Metades.** Cada licitação cai numa de duas metades pelo resto de `crc32(id_lic)` por 2. O parceiro é escolhido na metade 1 e o efeito é medido só na metade 2, para a escolha não contaminar a medida. Variante secundária, no tempo: escolha antes de 2019 (pela abertura, ou a publicação se não houver abertura) e medida de 2019 em diante.

**Grade de especificações (20).** Um empate isolado em um lote, para cada combinação de:

| Dimensão | Valores | Ponto da triagem |
|---|---|---|
| Distância mínima dos outros | 0,5%, 1%, **2%**, 5%, ou relativa: o valor mais próximo está mais longe que a mediana dos intervalos entre valores distintos consecutivos do lote | 12, 28 |
| Quantas empresas no valor | **exatamente 2**, ou 2 ou 3 (com 3, cada um dos 3 pares conta) | 28 |
| Posição | **qualquer**, ou topo: o valor é o 1º ou o 2º menor valor distinto do lote | 11 |

**Especificação primária:** 2%, exatamente 2, qualquer posição. É a regra em vigor (LAN-01 a LAN-04), para que a medição por par teste o mesmo sinal da medição por empresa.

**Teste primário (P1): a taxa de empate da empresa sobe quando o parceiro está no lote?** (pontos 3b e 24)
- Para cada empresa A, o parceiro B é a empresa com quem A teve mais lotes de empate isolado **na metade 1**, desde que sejam ao menos 2 (desempate: menor `crc32` da raiz).
- Na metade 2, para cada lote de A: exposição = B está no lote; desfecho = A está em algum empate isolado no lote, com qualquer empresa.
- Estratos: A × faixa de tamanho do lote (3, 4–5, 6–9, 10+). Cada empresa é comparada só com ela mesma, em lotes de tamanho parecido; isso dispensa o controle por faixas de volume e o de setor da empresa.
- Medida: razão de risco de Mantel-Haenszel. Inferência por permutação: dentro de cada estrato, sorteia-se de novo em quais lotes B "estava", mantendo o número; 2.000 sorteios; p unilateral = (1 + sorteios com razão ≥ a observada) ÷ 2.001. O intervalo de Greenland-Robins sai junto, só como descrição.

**Testes de falsificação** (pontos 8 e 28):
- **F1, desfecho de controle:** mesmo desenho, desfecho = A empata com **outra** empresa que não B. Se B só marca "lote de preço de tabela", este desfecho também sobe; se o mecanismo é o par, não sobe.
- **F2, parceiro placebo:** B' = a empresa que mais disputou lotes com A na metade 1 sem nenhum empate com A (pelo menos 5 lotes juntos). Desfecho e estratos de P1.
- **F3, concentração contra o acaso** (pontos 3a e 24): número de pares com 2 ou mais lotes de empate, e com 3 ou mais, e a parte dos lotes de empate que cai nesses pares, contra dois modelos nulos com 200 simulações cada. Nulo U: em cada lote com empate, o par empatado é sorteado entre os pares de participantes com raiz. Nulo P: o sorteio pesa cada par pelo produto da taxa de empate das duas empresas ((empates + 0,5) ÷ (lotes + 1)), o que preserva a propensão de cada empresa (empresa grande que empata com todo mundo). Excesso do par = observado menos o esperado pelo nulo U, somado nos lotes que o par disputou junto.

**Regra de decisão (fixada antes):** o sinal é **de par** se as três condições valem na especificação primária:
1. P1 com razão de risco acima de 1 e p de permutação abaixo de 0,05;
2. F1 com razão de risco menor que a metade da de P1;
3. F2 com p de permutação de 0,05 ou mais, ou razão de risco menor que a metade da de P1.

É **robusto** se a condição 1 vale em pelo menos 15 das 20 especificações. A curva das 20 especificações sai inteira, inclusive as que contrariam.

**Medidas secundárias (exploratórias):**
- **S1, impressão digital de centavos** (ponto 7): duas empresas no mesmo lote, com valores **diferentes** e a mesma terminação de centavos fora de ,00 e ,50. Mesmo desenho de P1 (parceiro de centavos escolhido na metade 1, com ao menos 2 lotes), F1 e F3. Mais a sobreposição: dos pares com 2 ou mais lotes de mesma terminação, quantos também têm empate isolado.
- **S2, empate no topo contra empate no meio** (ponto 11): além da grade, a parte dos lotes de empate em que o valor empatado é o 1º ou o 2º menor.
- **S3, supressão de lance como taxa** (ponto 22): nos lotes com etapa de lances ativa (alguém deu lance), A "suprime" quando aparece uma vez ou nenhuma na fase de lances (a primeira entrada repete a proposta). Desenho de P1, com o mesmo parceiro de empate: A suprime mais quando B está no lote? Com o placebo F2 ao lado.
- **S4, variante no tempo** de P1 (metades antes e depois de 2019).

**O que fica fora desta rodada:** ligar o par à punição (segundo estágio do ponto 24, só se o par passar aqui); categoria do item (o SIGA não a traz nesta tabela); horários dos lances (passo 4).

**Publicação.** Só agregados, em `docs/fluxos/medicoes/pares-2026-12-11.json`: nenhuma raiz, CNPJ ou nome. Contagem de empresas ou de pares abaixo de 5 sai como "<5" (ponto 19). Nenhum peso muda por causa deste resultado sem decisão do usuário.

#### Resultado (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php` (commit `1228021`, depois do desenho em `e522b9d`), em 33 s. Resultado em `docs/fluxos/medicoes/pares-2026-12-11.json`, só agregados. Base: 375.145 propostas, 49.292 lotes de 3 ou mais, 10.538 empresas; 7.906 lotes com empate isolado na especificação primária.

**Teste primário e falsificação (especificação primária, 604 empresas focais, 21.146 lotes da metade 2):**

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Empate da empresa quando o parceiro está no lote (razão de risco; 1 = sem efeito)"
    x-axis ["P1: empate com qualquer um", "F1: empate com outro", "F2: parceiro placebo", "S4: metades no tempo", "S1: centavos", "S3: supressão de lance"]
    y-axis "razão de risco" 0 --> 1.6
    bar [1.42, 0.67, 1.03, 1.15, 1.31, 0.97]
```

| Teste | Razão de risco (IC 95%) | p de permutação | Leitura |
|---|---|---|---|
| P1: A empata com alguém quando B está no lote | **1,42 (1,33–1,53)** | 0,0005 (o menor possível com 2.000 sorteios) | A taxa de empate da empresa sobe 42% quando o parceiro da outra metade está no lote |
| F1: A empata com **outra** empresa | 0,67 (0,61–0,74) | 1 | Não sobe; cai (ver ressalva 1) |
| F2: parceiro placebo (disputa muito com A, nunca empatou) | 1,03 (0,96–1,10) | 0,20 | Sem efeito |

**Regra de decisão:** as três condições valem (P1 acima de 1 com p < 0,05; F1 0,67, menor que a metade de 1,42; F2 com p 0,20). **Pela regra fixada antes, o sinal é de par.** É **robusto**: a condição 1 vale nas **20 de 20** especificações, com razão de 1,33 a 1,78:

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "P1 nas 20 especificações (razão de risco; todas com p < 0,05)"
    x-axis ["0,5% 2", "0,5% 2 t", "0,5% 3", "0,5% 3 t", "1% 2", "1% 2 t", "1% 3", "1% 3 t", "2% 2*", "2% 2 t", "2% 3", "2% 3 t", "5% 2", "5% 2 t", "5% 3", "5% 3 t", "rel 2", "rel 2 t", "rel 3", "rel 3 t"]
    y-axis "razão de risco" 0 --> 2
    bar [1.33, 1.47, 1.37, 1.52, 1.43, 1.55, 1.43, 1.49, 1.42, 1.59, 1.49, 1.51, 1.49, 1.66, 1.45, 1.53, 1.46, 1.60, 1.78, 1.76]
```

(distância mínima, quantas empresas no valor, "t" = só no topo; * = primária. A curva inteira, com F1 e F2 de cada uma, está no JSON.)

**F3, concentração contra o acaso:**

| Estatística | Observado | Nulo U, média (95%) | Nulo P, média (95%) |
|---|---|---|---|
| Pares com 2 ou mais lotes de empate | 1.407 | 1.255 (1.212–1.294) | 1.275 (1.241–1.315) |
| Pares com 3 ou mais | **724** | 486 (463–516) | 524 (499–551) |
| Lotes de empate dentro desses pares | **66%** | 45% (44–46%) | 48% (48–49%) |

Nenhuma das 200 simulações de cada nulo chegou ao observado (p = 0,005, o menor possível). Mesmo com o peso pela propensão de cada empresa a empatar (nulo P), sobram cerca de 200 pares a mais com 3 ou mais empates. Sob o nulo U, 129 pares têm excesso de 5 ou mais lotes.

**Secundárias (exploratórias):**
- **S1, centavos:** a mesma terminação incomum também se concentra em pares (603 pares com 3 ou mais lotes, contra 425 no nulo U; P1 1,31, de 1,20 a 1,42). Mas o F1 fica em 1,08 (0,98–1,17): a presença do parceiro também aumenta a coincidência com outras empresas. **Não passa na condição 2**; parte da coincidência de centavos é do tipo de lote, não do par. Dos 1.565 pares com 2 ou mais lotes de mesma terminação, 296 (19%) também têm empate isolado.
- **S2, topo:** 51% dos lotes de empate (4.012 de 7.906) têm o valor empatado como 1º ou 2º menor. Na grade, só no topo, P1 é um pouco mais forte (1,47 a 1,66 contra 1,33 a 1,49).
- **S3, supressão de lance:** **sem sinal.** A não deixa de dar lance mais vezes quando o parceiro está no lote (0,97; 0,94–1,00); com o placebo, 0,92.
- **S4, metades no tempo:** com o parceiro escolhido antes de 2019 e o efeito medido de 2019 em diante, P1 = 1,15 (1,01–1,32), p 0,014; F1 0,57; F2 0,94. **O par persiste no tempo**, mais fraco.

**Ressalvas:**
1. **Parte do F1 abaixo de 1 é mecânica.** Quando A empata com B, aquele valor já tem duas empresas, e A não pode estar em outro empate isolado no mesmo valor. A condição 2 passa (0,67 contra o limite de 0,71), mas por pouco, e com essa ajuda. O F2 (placebo em 1,03) é a falsificação mais limpa.
2. O F2 dá entre 1,03 e 1,41 nas outras especificações, com p < 0,05 em 14 delas: disputar junto com frequência traz um efeito pequeno de "mesmo tipo de lote", bem menor que o do parceiro de empate.
3. A razão de 1,4 por lote é moderada. O que separa é a **concentração**: cerca de 200 a 240 pares repetem o empate muito acima do acaso. Isso diz que o par é a unidade certa; **não diz que esses pares são cartel**, nem que antecipam punição. Preço de tabela de um fornecedor comum, distribuidor e representante da mesma marca produzem o mesmo padrão.
4. Item sem categoria: não dá para separar "mesmo produto de marca única" de "planilha comum".

**O que isto decide:** a pergunta do passo 2 era se o par é a unidade certa. É. O próximo passo natural, que fica para decisão do usuário, é o segundo estágio: os pares em excesso antes do corte antecipam punição das empresas? (teste retroativo por par, com o mesmo cuidado de desenho fixado antes). A recoleta com horários (passo 4) passa a ter justificativa, mas não é urgente: a supressão de lance não mostrou nada. **Nenhum peso foi mudado; o sinal continua fora do score.**

### Segundo estágio: o par em excesso antecipa punição? (desenho registrado em 11/12/2026, antes de rodar)

Por que: a medição anterior mostrou que o empate isolado se concentra em pares (o par é a unidade certa). Falta a pergunta que importa para o painel: **a empresa que, antes do corte, repete empate isolado com o mesmo parceiro é mais punida depois?** É o segundo estágio do ponto 24 do parecer, pedido pelo usuário em 11/12/2026. Desenho gravado e enviado ao repositório antes de qualquer execução; o que não está aqui sai rotulado como exploratório.

**Mesma moldura do teste retroativo dos lances** (seção "Proposta igual e isolada contra sanção..."): cortes em 01/01/2022, 2023 e 2024; universo = o de `rt_base` (contrato nos 3 anos antes do corte, sem ente público, sem sanção estadual **vigente** no corte) restrito às empresas com proposta em licitação aberta antes do corte; rótulos R1 (principal), R2 e R5 na janela de 24 meses; só propostas de licitações abertas antes do corte (sem vazamento). Empate isolado pela especificação primária (LAN-01 a LAN-04), contado **por par** de raízes.

**Sinal primário — `par_repetido`:** a empresa tem, antes do corte, ao menos um parceiro com quem empatou em **3 ou mais lotes** distintos. O limiar 3 vem da medição anterior (é onde a concentração mais se afastou do acaso: 724 pares contra 486 a 524) e fica fixo.

**Contraste primário:** razão de risco de Mantel-Haenszel de `par_repetido` contra o resto do universo coberto, nas faixas cruzadas de número de contratos × lotes disputados (as mesmas 25 do teste anterior), nos três cortes somados (estratos = corte × faixa), rótulo R1. Inferência: intervalo de Greenland-Robins e p de permutação unilateral, sorteando de novo o sinal entre as empresas de cada estrato (corte × faixa), com o mesmo número de sinalizadas; 2.000 sorteios; semente fixa.

**Regra de decisão (fixada antes):** o par em excesso antecipa punição se (1) a RR primária passa de 1 com p de permutação abaixo de 0,05, e (2) o placebo F2 abaixo tem p de 0,05 ou mais, ou RR menor que a metade da primária. Se (1) falhar, a leitura escrita será "evidência insuficiente", com o efeito mínimo detectável calculado do próprio intervalo, nunca "não antecipa".

**Falsificação:**
- **F1, separar par de volume de empate:** entre as empresas com ao menos um lote de empate isolado antes do corte, `par_repetido` contra quem tem empates espalhados, estratificando também pelo número de lotes de empate (1, 2–4, 5–14, 15+). Se o efeito for só volume de empate, some aqui.
- **F2, par placebo:** a empresa tem um parceiro com quem disputou ao menos tantos lotes quanto o par mediano de `par_repetido` (número medido e impresso pela ferramenta), sem nenhum empate isolado com ele antes do corte. Mede "disputar muito com a mesma empresa", sem o empate.
- **F3, placebo de corte:** o mesmo sinal calculado só com propostas **posteriores** ao corte (dentro da janela). Se ele "prevê" tão bem quanto o anterior, o que se mede é um traço estável da empresa, não um comportamento datado. Exploratório.

**Exploratórias:** limiar de 2 lotes (`par_repetido_2`); R2 e R5; cada corte separado; e "parceiro punido": empresa cujo parceiro de `par_repetido` já tinha sanção estadual ou federal antes do corte (contágio por associação, como nos sócios).

**Potência, dita antes:** com cerca de 140 positivos de R1 nos três cortes, o teste só deve detectar razão de risco de 2 ou mais. A ferramenta imprime o efeito mínimo detectável de cada contraste.

**Publicação:** só agregados, em `docs/fluxos/medicoes/pares-punicao-2026-12-11.json`; contagem de empresas de 1 a 4 sai como "<5". Nenhum peso muda por este resultado sem decisão do usuário.

#### Resultado do segundo estágio (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php --punicao` (commit `5f1e40a`, depois do desenho em `a2fa520`), em 41 s. Resultado em `docs/fluxos/medicoes/pares-punicao-2026-12-11.json`, só agregados.

Empresas cobertas: 1.728, 1.885 e 2.180 nos três cortes. Com `par_repetido` (algum parceiro com 3 ou mais lotes de empate antes do corte): 203, 227 e 270. Mediana de lotes disputados juntos nesses pares (L*, que define o placebo): 40, 40 e 41.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Sanção grave (R1) nos 24 meses seguintes, 3 cortes somados (razão de risco; 1 = sem efeito)"
    x-axis ["par repetido (primária)", "F1: só quem empata", "F2: par placebo", "F3: sinal depois do corte", "parceiro punido"]
    y-axis "razão de risco" 0 --> 2
    bar [1.23, 0.54, 1.47, 1.22, 1.01]
```

| R1, três cortes somados | Empresas com o sinal (positivas) | Razão de risco (IC 95%) | p de permutação | Detectável |
|---|---|---|---|---|
| **Primária: `par_repetido`** | 700 (46) | **1,23 (0,76–1,99)** | **0,16** | 2,0 |
| F1: só entre quem tem empate, com faixa de volume de empate | 700 (46) | 0,54 (0,28–1,05) | 0,95 | 2,6 |
| F2: par placebo (disputa ≥ L* lotes junto, nunca empatou) | 842 (60) | 1,47 (0,85–2,52) | 0,10 | 2,2 |
| F3: o mesmo sinal, só com propostas depois do corte | 277 (19) | 1,22 (0,74–2,00) | 0,23 | 2,0 |
| `par_repetido_2` (2 ou mais lotes, exploratório) | 1.068 (63) | 1,30 (0,78–2,17) | — | 2,1 |
| `parceiro_punido` (exploratório) | 264 (20) | 1,01 (0,59–1,75) | — | 2,2 |

Outros rótulos (exploratórios): R5, fraude, `par_repetido` 1,61 (0,85–3,02), com 30 positivas; R2 1,01 (0,72–1,41). O par placebo dá 1,70 (1,16–2,49) em R2.

**Regra de decisão:** a condição 1 falha (p 0,16). **Leitura: evidência insuficiente.** O teste só detectaria, com 80% de poder, uma razão de risco de 2,0 ou mais. Não se mostrou que o par em excesso não antecipa punição; mostrou-se que, se antecipa, o efeito é menor que o dobro.

O que os controles dizem, além do nulo:
- **F1 contraria o sinal.** Entre empresas com o mesmo volume de empates, concentrar os empates num parceiro não aumenta a punição (0,54). O pouco que a primária mostra é volume de empate, não o par.
- **F2 dá mais que a primária.** Disputar muitos lotes com a mesma empresa, sem nunca empatar, se associa tanto ou mais à punição (1,47 em R1 e 1,70 em R2, este com intervalo acima de 1). É exposição: quem está sempre nos mesmos pregões é quem tem muitos contratos, e o controle por faixas não absorve isso inteiro.
- **F3 empata com a primária** (1,22 contra 1,23). Se houvesse sinal, ele seria de traço estável da empresa, não de comportamento datado.
- R5 (fraude) aponta para cima (1,61), mas com 30 casos e intervalo de 0,85 a 3,02. Direção a acompanhar, não resultado.

**Conclusão dos dois estágios:** o empate isolado é um fenômeno de par (estágio 1: concentração muito acima do acaso), mas o par em excesso **não mostrou** antecipar punição estadual com a potência que temos (estágio 2). Continua fora do score. O uso que sobra é o do piloto e do parecer (ponto 29): contexto na ficha do lote ou do processo, nunca na da empresa, se o usuário decidir mostrar. Para testar com mais potência, o caminho é o desfecho contínuo e os rótulos de cartel (passo 5 da triagem), não mais cortes deste mesmo rótulo. **Nenhum peso foi mudado.**

### Desfecho contínuo: o par repetido paga menos desconto? (desenho registrado em 11/12/2026, antes de rodar)

Por que: os dois estágios acima mostraram que o empate isolado é fenômeno de par, mas a punição estadual é um gabarito raro demais para testar se ele antecipa dano (o teste só veria efeito de 2 vezes ou mais). O parecer externo (ponto 20 da triagem) sugere trocar a punição por um **desfecho contínuo**, que existe em toda licitação. Este é o primeiro: **quanto o Estado pagou em relação ao estimado.** Se o par repetido combina preço, a licitação em que ele aparece deveria fechar mais perto do estimado.

Este desenho foi gravado no repositório **antes** de qualquer execução. O que não está aqui é exploratório e sai rotulado assim.

**Inventário dos dados (sondado em 11/12/2026, no banco de produção):**
- Licitações com propostas em `siga_lance`: 20.783, todas com registro em `siga_licitacao`; 20.445 com estimado e homologado maiores que zero. 98% são pregão eletrônico de menor preço; 6.597 são registro de preços.
- Razão homologado ÷ estimado nessas 20.445: 212 abaixo de 0,2; 2.228 de 0,2 a 0,5; 7.000 de 0,5 a 0,8; 5.359 de 0,8 a 0,95; 3.532 de 0,95 a 0,999; 1.824 iguais a 1; 244 de 1 a 1,5; 46 acima de 1,5.
- Itens de contrato com quantidade e preço aditivados: o arquivo do SIGA (346 mil linhas, baixado em 28/11/2026) existe, mas a tabela `siga_item` está **vazia** em produção. Aditivo como desfecho exige carregar os itens e ligar contrato a licitação: fica para depois.
- Vencedor por item (`siga_participante`): 20.530 das licitações com lances. É a base da concentração de vitórias por órgão, o segundo desfecho, ainda não desenhado.

**Cuidado já conhecido (seção 18.3):** no PNCP, o homologado da compra inteira não era preço (segundo colocado somado, estimado de ata como teto). Por isso a primária fica **fora do registro de preços** e o resultado se lê como desconto da licitação, não como preço de item.

**Unidade e universo.** Licitação com propostas em `siga_lance`, status Homologado, critério Menor Preço, estimado e homologado maiores que zero, razão r = homologado ÷ estimado entre 0 (exclusive) e 1,5. Primária: fora do registro de preços (`srp` = N). r maior = menos desconto.

**Metades.** As mesmas do estágio 1: resto de `crc32(id_lic)` por 2. O par é escolhido na metade 1; o desfecho é medido só nas licitações da metade 2.

**Exposição primária (E1):** a licitação (metade 2) tem algum lote com empate isolado (especificação primária: LAN-01 a LAN-04) de um **par repetido**, isto é, um par com 2 ou mais lotes de empate isolado na metade 1.
**Exposição secundária (E2, exploratória):** a licitação tem algum lote com empate isolado, de qualquer par (todas as licitações, sem metades).

**Estratos:** ano (abertura, ou publicação se não houver) × faixa de número de lotes com proposta (1; 2 a 5; 6 a 20; 21 ou mais) × faixa da mediana de participantes por lote (até 3; 4 a 5; 6 a 9; 10 ou mais). Mais lotes e mais participantes dão mais chance de empate e mudam o desconto; o estrato absorve isso.

**Medida.** Dentro de cada estrato, r vira percentil (posto médio ÷ N, com empates no posto médio). Estatística: diferença média de percentil entre expostas e não expostas, ponderada pelo número de expostas do estrato (estratos sem exposta ou sem controle saem). Inferência por permutação: dentro de cada estrato, sorteia-se de novo quais licitações são expostas, mantendo o número; 2.000 sorteios; p unilateral = (1 + sorteios com diferença ≥ a observada) ÷ 2.001. Também se publicam, como descrição, a mediana de r das expostas e das não expostas e a diferença ponderada de r bruto. Efeito detectável = 2,8 × desvio-padrão da diferença nos sorteios.

**Testes de falsificação:**
- **F1, par placebo:** exposição = a licitação (metade 2) tem algum lote em que aparecem as duas empresas de um par que disputou 5 ou mais lotes junto na metade 1 sem nenhum empate. Mesmo desfecho e estratos. É o controle de exposição do segundo estágio: quem disputa sempre junto, sem combinar valor.
- **F2, registro de preços:** a primária repetida só com `srp` = S. O estimado de ata é teto, então o efeito deveria ser menor ou nenhum. Se for igual ou maior, o que se mede é o tipo de compra, não o par.

**Sensibilidade (exploratória):** S1 sem as licitações com r exatamente 1 (pode ser estimado copiado do homologado); S2 só pregão da Lei 8.666.

**Regra de decisão, fixada antes de rodar:**
- **Sinal de preço:** primária com diferença ≥ 0,05 (5 pontos de percentil) e p < 0,05, **e** F1 com p ≥ 0,05 ou diferença menor que a metade da primária.
- **Exposição, não par:** primária com p < 0,05 e F1 com diferença igual ou maior que a da primária e p < 0,05.
- **Sem efeito detectável:** primária com p ≥ 0,05. O texto diz o efeito detectável.
- **Inconclusivo:** qualquer outra combinação.

Nenhum peso muda por este teste. Rótulos de cartel (CADE, TCE-RJ, MP-RJ; ponto 21) são levantados à parte, antes de qualquer medição.

#### Resultado do desfecho contínuo (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php --desconto` (commit `c75cc56`, depois do desenho em `8ce1b96`), em 1,7 s de CPU e 142 MB. Resultado em `docs/fluxos/medicoes/desconto-2026-12-11.json`, só agregados.

Universo: 19.262 licitações (9.639 na metade 1, 9.623 na metade 2; 6.498 da metade 2 fora do registro de preços). Pares repetidos escolhidos na metade 1: 702. Pares placebo: 27.684.

Diferença de percentil de r dentro do estrato (positivo = **menos** desconto entre as expostas; 0 = nenhuma diferença):

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Desconto: diferença de percentil (expostas - controles; positivo = menos desconto)"
    x-axis ["primária: par repetido", "F1: par placebo", "F2: registro de preços", "S1: sem r = 1", "S2: pregão 8.666", "E2: qualquer empate"]
    y-axis "pontos de percentil" -6 --> 6
    bar [-3.3, 0.8, 0.8, -2.7, -3.2, -4.7]
```

| Teste | Expostas | Controles | Diferença de percentil | p (unilateral, menos desconto) | Detectável | Mediana de r, expostas × controles |
|---|---|---|---|---|---|---|
| **Primária: par repetido, fora do registro de preços** | 181 | 2.739 | **−3,3** | **0,92** | 7,0 | 0,733 × 0,791 |
| F1: par placebo | 3.177 | 2.713 | +0,8 | 0,32 | 4,3 | 0,762 × 0,924 |
| F2: par repetido no registro de preços | 218 | 1.342 | +0,8 | 0,38 | 7,1 | 0,738 × 0,822 |
| S1: sem as de r igual a 1 | 181 | 2.672 | −2,7 | 0,87 | 6,6 | 0,733 × 0,783 |
| S2: só pregão da Lei 8.666 | 174 | 2.650 | −3,2 | 0,92 | 6,9 | 0,732 × 0,789 |
| E2: qualquer empate isolado (exploratório) | 2.000 | 10.853 | −4,7 | 1,00 | 2,4 | 0,719 × 0,830 |

As medianas brutas comparam grupos de estratos diferentes e só descrevem; a comparação justa é a diferença de percentil dentro do estrato.

**Regra de decisão:** a primária tem p 0,92. **Leitura: sem efeito detectável.** O teste veria, com 80% de poder, uma diferença de 7 pontos de percentil para o lado de menos desconto, e não viu nada nessa direção.

O que se lê além da regra:
- **A direção é a contrária.** As licitações com o par repetido fecham com um pouco **mais** desconto (−3,3 pontos), e isso se repete em S1 e S2. Com qualquer empate isolado (E2, 2.000 licitações), o desconto maior é nítido: −4,7 pontos, com efeito detectável de 2,4, ou seja, fora do que o acaso explicaria (o p unilateral de 1,00 só diz que não há nada no lado testado).
- Uma leitura possível, não testada: o empate isolado aparece onde muitos fornecedores cotam o mesmo preço de tabela ou de catálogo, em itens disputados, e é ali que o desconto sobre o estimado é maior. É o oposto do retrato de cartel (preço combinado, desconto baixo).
- F1 e F2 ficam em zero, como deveriam.

**Conclusão:** pelo desconto da licitação, o par repetido não paga mais caro. Somado aos dois estágios anteriores, o empate isolado é fenômeno de par, mas não se mostrou ligado nem a punição nem a preço pior para o Estado. Continua fora do score, e a coleta de horários dos lances (passo 4 da triagem) perde a justificativa principal. O desconto da licitação inteira é medida grossa (seção 18.3): um teste mais fino exigiria preço por item, que o SIGA traz só para o vencedor e o ofertado de cada participante (`siga_participante`). **Nenhum peso foi mudado.**

### Desfecho contínuo: o par repetido concentra vitórias por órgão? (desenho registrado em 11/12/2026, antes de rodar)

Por que: um cartel de licitação costuma **dividir o mercado**. Cada membro fica com alguns órgãos e, nos outros, entra só para cobrir (proposta para perder). O sinal é a empresa que disputa em muitos órgãos e vence em poucos. É o segundo desfecho contínuo do ponto 20 da triagem; o primeiro (desconto) não mostrou efeito.

Este desenho foi gravado no repositório **antes** de qualquer execução. O que não está aqui é exploratório e sai rotulado assim.

**Inventário (sondado em 11/12/2026):** `siga_participante` cobre 25.259 licitações com vencedor marcado por item; `siga_licitacao` tem 118 unidades (órgãos), com as 5 maiores somando 17 mil licitações. Entre 2023 e 2024, 437 empresas venceram 3 ou mais licitações, em 3,3 órgãos em média. Poucas para cortes no tempo: por isso o desenho usa as metades, como o desconto.

**Metades.** As do estágio 1: resto de `crc32(id da licitação)` por 2. O par é escolhido na metade 1 (propostas de `siga_lance`); o desfecho é medido só com as licitações da metade 2 (participantes de `siga_participante`, com ou sem lances coletados).

**Unidade e universo.** Empresa (raiz do CNPJ) que, na metade 2, participou de licitações em 2 ou mais órgãos e venceu 3 ou mais licitações. Participar = ter alguma linha em `siga_participante` na licitação; vencer = ser vencedora de algum item dela. Órgão = `unidade` da licitação. Cada licitação conta uma vez, qualquer que seja o número de itens.

**Desfecho primário — concentração das vitórias além da participação:** D = HHI das vitórias por órgão − HHI das participações por órgão. HHI = soma dos quadrados das partes de cada órgão (de 1/n a 1). D > 0 quer dizer que a empresa vence em menos órgãos do que aqueles em que disputa. Subtrair a participação tira a especialização legítima (fornecedor de hospital disputa só em saúde).

**Exposição primária (E1):** a empresa tem, na metade 1, um **par repetido**: um parceiro com quem teve 2 ou mais lotes de empate isolado (especificação primária, LAN-01 a LAN-04). É o mesmo par do desconto.

**Estratos:** faixa de vitórias na metade 2 (3–4; 5–9; 10–29; 30+) × faixa de órgãos em que participou na metade 2 (2; 3–4; 5–9; 10+). Com poucas vitórias, o HHI das vitórias sobe sozinho; o estrato absorve isso.

**Medida e inferência:** as mesmas do desconto. Percentil de D dentro do estrato (posto médio), diferença média ponderada pelo número de expostas, 2.000 permutações dentro do estrato, p unilateral (expostas com D maior), efeito detectável = 2,8 × desvio-padrão dos sorteios. Também se publicam a mediana de D das expostas e das controles.

**Testes de falsificação:**
- **F1, par placebo:** exposição = a empresa tem, na metade 1, um parceiro com quem disputou 5 ou mais lotes sem nenhum empate isolado, e não tem par repetido. Mede "disputar sempre com a mesma empresa", sem o empate.
- **F2, desfecho de controle:** o mesmo teste primário com o HHI só das participações. Se as expostas já disputam em menos órgãos, a diferença em D pode vir daí; o texto diz o tamanho.

**Exploratórias:** S1 com limiar de par de 3 lotes; S2 com outro desfecho, a parte das vitórias da empresa no seu órgão principal; S3 só empresas com 5 ou mais vitórias.

**Regra de decisão, fixada antes de rodar:**
- **Sinal de divisão de mercado:** primária com diferença ≥ 0,05 (5 pontos de percentil) e p < 0,05, **e** F1 com p ≥ 0,05 ou diferença menor que a metade da primária.
- **Exposição, não par:** primária com p < 0,05 e F1 com diferença igual ou maior e p < 0,05.
- **Sem efeito detectável:** primária com p ≥ 0,05. O texto diz o efeito detectável.
- **Inconclusivo:** qualquer outra combinação.

**Limite conhecido:** a divisão de mercado dentro de um mesmo órgão (rodízio entre itens ou entre licitações do órgão) não aparece neste desfecho; é outra medição, por par e por órgão. Nenhum peso muda por este teste.

#### Resultado da concentração de vitórias por órgão (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php --orgaos` (commit `5d16a83`, depois do desenho em `8121fae`), em 1,4 s de CPU e 126 MB. Resultado em `docs/fluxos/medicoes/orgaos-2026-12-11.json`, só agregados.

Universo: 1.372 empresas que, na metade 2 (12.587 licitações com participantes), disputaram em 2 ou mais órgãos e venceram 3 ou mais licitações. Com par repetido na metade 1: 370. Com par placebo, sem par repetido: 641.

Diferença de percentil dentro do estrato (positivo = expostas com o desfecho maior):

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Vitórias por órgão: diferença de percentil (expostas - controles)"
    x-axis ["primária: D, par repetido", "F1: D, par placebo", "F2: HHI das participações", "S1: par de 3 lotes", "S2: parte no órgão principal", "S3: 5+ vitórias"]
    y-axis "pontos de percentil" -8 --> 8
    bar [-4.5, 3.2, 5.2, -4.3, 2.6, -6.7]
```

| Teste | Expostas | Controles | Diferença de percentil | p (unilateral) | Detectável | Mediana, expostas × controles |
|---|---|---|---|---|---|---|
| **Primária: D, par repetido** | 369 | 1.002 | **−4,5** | **0,97** | 6,9 | 0,045 × 0,114 |
| F1: D, par placebo | 641 | 730 | +3,2 | 0,03 | 4,7 | 0,122 × 0,076 |
| F2: HHI das participações, par repetido | 369 | 1.002 | +5,2 | 0,02 | 7,1 | 0,263 × 0,237 |
| S1: par de 3 lotes ou mais | 249 | 1.122 | −4,3 | 0,95 | 7,4 | 0,034 × 0,111 |
| S2: parte das vitórias no órgão principal | 369 | 1.002 | +2,6 | 0,14 | 7,0 | 0,447 × 0,455 |
| S3: só 5 ou mais vitórias | 302 | 486 | −6,7 | 0,99 | 8,4 | 0,034 × 0,080 |

**Regra de decisão:** a primária tem p 0,97. **Leitura: sem efeito detectável.** O teste veria, com 80% de poder, 7 pontos de percentil para o lado da divisão de mercado.

O que se lê além da regra:
- **De novo, a direção é a contrária.** As empresas com par repetido vencem **mais espalhado** do que disputam (D menor), e isso se repete com o par de 3 lotes e entre as que mais vencem.
- **F2 explica parte disso.** As empresas com par repetido já disputam em menos órgãos (HHI das participações 5 pontos maior, p 0,02). Como D subtrai a participação, quem disputa concentrado tende a ter D menor. O desfecho não está livre desse efeito, mas ele não cria divisão de mercado onde não há: S2, que olha só as vitórias, também fica perto de zero.
- **F1, o par placebo, dá um pouco de D positivo** (3,2 pontos, p 0,03). Disputar sempre com a mesma empresa, sem empatar, se associa a vencer um pouco mais concentrado. É a mesma exposição que apareceu no segundo estágio, e não é o empate.

**Conclusão:** o par repetido não mostra divisão de mercado entre órgãos. Somado ao desconto, os dois desfechos contínuos dizem o mesmo: o empate isolado é fenômeno de par, sem sinal de dano para o Estado. Fica fora do score. Falta, se o usuário quiser, o rodízio **dentro** do órgão (por par e por órgão), que este desenho não vê. **Nenhum peso foi mudado.**

### Rodízio dentro do órgão: o par repetido se reveza nas vitórias? (desenho registrado em 11/12/2026, antes de rodar)

Por que: a medição anterior olhou a divisão de mercado **entre** órgãos e não viu nada. Um cartel também pode dividir **dentro** do mesmo órgão: as duas empresas disputam juntas e se revezam (uma licitação para cada), ou repartem os itens de uma mesma licitação. Pedido do usuário em 11/12/2026. A unidade agora é o **par num órgão**.

Este desenho foi gravado no repositório **antes** de qualquer execução. O que não está aqui é exploratório e sai rotulado assim.

**Pares e metades.** As metades do estágio 1 (resto de `crc32(id da licitação)` por 2). Na metade 1, com as propostas de `siga_lance`:
- **par repetido:** 2 ou mais lotes de empate isolado entre as duas empresas (especificação primária, LAN-01 a LAN-04);
- **par placebo:** 5 ou mais lotes disputados juntos, sem nenhum empate isolado entre elas.

O grupo de comparação é o par placebo, e não um par qualquer: as duas empresas também disputam sempre juntas, só que sem empatar. Assim a comparação isola o empate, não a convivência.

**Dados do desfecho.** Só licitações da metade 2, de `siga_participante` (quem disputou cada item e quem venceu) junto de `siga_licitacao` (órgão e data de abertura). Uma licitação é **disputada pelo par** quando A e B aparecem nela, em algum item.

**Sequência do par no órgão.** As licitações disputadas pelo par no órgão, em ordem de abertura (desempate pelo id), em que A ou B venceu algum item **disputado pelos dois**. Cada uma é marcada A, se A venceu mais desses itens que B; B, no caso contrário; empate de itens sai da sequência.

**Desfecho primário: alternância.** Para cada sequência com pelo menos 4 licitações e com A e B vencendo ao menos uma vez cada, conta-se o número de trocas de vencedor (corridas, teste de Wald-Wolfowitz) e calcula-se z = (corridas − esperado) ÷ desvio, sob ordem ao acaso dado o número de vitórias de A e de B. z > 0 = mais revezamento que o acaso.

**Estatística e inferência.** A média de z dos pares repetidos menos a média de z dos pares placebo, por sequência (par × órgão). Permutação: sorteia-se de novo qual par é repetido e qual é placebo, **no nível do par** (todas as sequências de um par mudam juntas), mantendo o número de pares; 2.000 sorteios; p unilateral (repetido com mais alternância); semente fixa. Efeito detectável = 2,8 × desvio-padrão da diferença nos sorteios.

**Desfechos secundários (exploratórios):**
- **Equilíbrio:** entre as sequências do par no órgão com 3 ou mais licitações, a parte em que A e B venceram ao menos uma vez cada.
- **Repartição de itens:** entre as licitações disputadas pelo par com 2 ou mais itens disputados pelos dois, a parte em que A e B venceram ao menos um item cada. Comparação por faixa de itens disputados pelos dois (2; 3–5; 6+).
- **Cobertura:** entre os itens disputados pelos dois, a parte vencida por A ou por B, por faixa de participantes do item (2; 3; 4–5; 6–9; 10+). Com proposta de cobertura, a do par sobe.

Os secundários usam a mesma permutação no nível do par, sobre a diferença de proporções (ponderada pelas faixas onde houver).

**Testes de falsificação:**
- **F1, ordem embaralhada:** o desfecho primário com a sequência ordenada por `crc32(id)` em vez da data. A alternância sob ordem ao acaso tem esperança zero; se a diferença continuar, o que se mede não é revezamento no tempo, e sim outra propriedade da sequência.
- **F2, pares comuns do órgão:** o mesmo z para pares que disputaram juntos 4 ou mais licitações do órgão na metade 2 sem serem repetidos nem placebo. Mostra o nível de base; não entra na regra.

**Potência:** é provável que poucas sequências passem do mínimo de 4. A ferramenta imprime quantas há em cada grupo. Se houver menos de 30 sequências de pares repetidos, o resultado sai **só como descrição**, sem leitura pela regra.

**Regra de decisão, fixada antes de rodar:**
- **Sinal de rodízio:** diferença de z ≥ 0,3 e p < 0,05, **e** F1 com diferença menor que a metade da primária.
- **Sem efeito detectável:** p ≥ 0,05. O texto diz o efeito detectável.
- **Inconclusivo:** qualquer outra combinação.

Só agregados, em `docs/fluxos/medicoes/rodizio-2026-12-11.json`; pares e empresas de 1 a 4 saem como "<5", sem raiz nem nome de órgão. Nenhum peso muda por este teste.

#### Resultado do rodízio dentro do órgão (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php --rodizio` (commit `a56337b`, depois do desenho em `ac413d7`), em 2,2 s de CPU e 126 MB. Resultado em `docs/fluxos/medicoes/rodizio-2026-12-11.json`, só agregados.

Na metade 2 (12.587 licitações), 586 dos 702 pares repetidos e 20.001 dos 27.684 pares placebo disputaram juntos alguma licitação. Sequências válidas, com 4 ou mais licitações no mesmo órgão e vitória dos dois lados: 257 de 144 pares repetidos e 652 de 537 pares placebo. Passa do mínimo de 30, e a regra vale.

| Teste | Pares repetidos (obs.) | Pares placebo (obs.) | Repetidos | Placebo | Diferença | p | Detectável |
|---|---|---|---|---|---|---|---|
| **Primária: alternância (z de corridas)** | 144 (257) | 537 (652) | −0,12 | −0,08 | **−0,05** | **0,70** | 0,26 |
| F1: alternância com a ordem sorteada | 144 (257) | 537 (652) | −0,08 | +0,06 | −0,13 | 0,95 | 0,22 |
| Equilíbrio: os dois vencem no órgão (exploratório) | 220 (436) | 1.600 (2.053) | 71% | 53% | +18 pontos | 0,0005 | 10 pontos |
| Repartição de itens na mesma licitação (exploratório) | 529 (6.866) | 15.156 (55.934) | 6,3% | 2,9% | +3,4 pontos | 0,0005 | 1,6 ponto |
| Cobertura: um dos dois vence o item (exploratório) | 576 (46.190) | 19.710 (471.810) | 26,5% | 22,6% | −0,5 ponto (por faixa) | 0,54 | 7,7 pontos |

Na cobertura, as porcentagens são brutas; a diferença compara itens com o mesmo número de participantes, e aí some.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Alternância das vitórias no órgão (z de corridas; 0 = acaso; positivo = revezamento)"
    x-axis ["<= -2", "-2 a -1", "-1 a 0", "0 a 1", "1 a 2", "> 2"]
    y-axis "% das sequências" 0 --> 45
    bar [3, 28, 19, 38, 11, 1]
    line [3, 31, 15, 43, 8, 1]
```

Barras: pares repetidos; linha: pares placebo. A faixa "> 2" tem menos de 5 sequências em cada grupo e foi desenhada como 1%. O z de sequências curtas só toma poucos valores, por isso as faixas ficam desiguais.

**Regra de decisão:** a primária tem p 0,70. **Leitura: sem efeito detectável.** O teste veria uma diferença de z de 0,26, e não há revezamento nenhum: as duas curvas se sobrepõem, centradas um pouco abaixo de zero.

O que se lê além da regra:
- **Os pares repetidos dividem mais as vitórias, mas sem se revezar.** No órgão em que se encontram, os dois vencem alguma vez em 71% dos casos, contra 53% do par placebo, e repartem os itens de uma mesma licitação duas vezes mais (6,3% contra 2,9%). As duas diferenças passam longe do acaso. São desfechos **exploratórios**, fora da regra.
- **A leitura mais simples não é cartel.** Empatar com frequência quer dizer cotar o mesmo preço, ou seja, duas empresas de **força parecida** no mesmo produto. É natural que cada uma vença às vezes. O par placebo inclui pares desiguais (a grande que sempre vence a pequena), e isso puxa o equilíbrio dele para baixo. Para separar divisão combinada de força parecida, seria preciso comparar com pares placebo de taxa de vitória parecida, o que este desenho não fez.
- **A cobertura não difere** quando se comparam itens do mesmo tamanho: o par repetido não vence o item mais do que o placebo.
- F2 (pares comuns do órgão) ficou com menos de 5 pares na amostra de 1 em 50 e não diz nada.

**Conclusão:** não há rodízio no tempo. Fica um achado exploratório de **divisão equilibrada** das vitórias e dos itens, que pode ser só semelhança de força. Ele não entra no score. Se o usuário quiser ir adiante, o próximo teste, registrado antes, compararia com pares placebo de taxa de vitória parecida. **Nenhum peso foi mudado.**

### Divisão das vitórias com pares de força parecida (desenho registrado em 11/12/2026, antes de rodar)

Por que: no rodízio (seção anterior), os pares repetidos dividiram mais as vitórias que o par placebo: os dois vencem no órgão em 71% contra 53%, e repartem os itens da mesma licitação em 6,3% contra 2,9%. A leitura mais simples é **força parecida**: quem empata cota o mesmo preço, e duas empresas de força parecida naturalmente vencem uma vez cada. Este teste compara só pares de força parecida. Pedido do usuário em 11/12/2026.

Este desenho foi gravado no repositório **antes** de qualquer execução.

**Força da empresa:** a taxa de vitória na **metade 1**, isto é, as licitações vencidas ÷ as licitações disputadas em `siga_participante` (cada licitação conta uma vez), com mínimo de 5 disputadas. A força vem da metade 1 e o desfecho da metade 2: uma não contamina a outra. Empresa sem o mínimo sai do teste.

**Semelhança do par:** razão de força = menor taxa ÷ maior taxa (de 0 a 1). Faixas: menos de 0,25; 0,25 a 0,5; 0,5 a 0,8; 0,8 ou mais. Também a força média do par: menos de 0,2; 0,2 a 0,4; 0,4 ou mais.

**Pares, metades, órgão e sequência:** como no rodízio. São os mesmos pares repetidos e placebo, escolhidos na metade 1, e a mesma sequência do par no órgão na metade 2.

**Desfecho primário: equilíbrio.** Para cada par × órgão com 3 ou mais licitações na sequência: 1 se A e B venceram ao menos uma vez cada, 0 se não.

**Estratos:** faixa da razão de força × faixa da força média × faixa do tamanho da sequência (3; 4–5; 6–9; 10+). Sequência mais longa dá mais chance de os dois vencerem; o estrato absorve isso.

**Estatística e inferência:** diferença de proporção (repetido − placebo) dentro do estrato, ponderada pelo número de observações de pares repetidos no estrato, só nos estratos com os dois grupos. Permutação dos rótulos no nível do par, como no rodízio: 2.000 sorteios, p unilateral (repetido com mais equilíbrio), semente fixa. Efeito detectável = 2,8 × desvio-padrão dos sorteios.

**Secundário: repartição de itens.** O desfecho de repartição do rodízio, com estratos = faixa da razão de força × faixa da força média × faixa de itens disputados pelos dois (2; 3–5; 6+). Mesma estatística.

**Checagem da medida de força (descritiva):** a proporção de equilíbrio dos pares placebo em cada faixa da razão de força. Se a força explica o equilíbrio, essa proporção sobe com a semelhança. Se não subir, a medida de força é fraca, e o teste perde o valor de controle; o texto diz isso.

**Regra de decisão, fixada antes de rodar (primária):**
- **Divisão além da força:** diferença ≥ 0,10 (10 pontos) e p < 0,05.
- **Explicado pela força:** p ≥ 0,05, ou diferença < 0,05. O texto diz o efeito detectável.
- **Inconclusivo:** qualquer outra combinação (por exemplo, p < 0,05 com diferença entre 0,05 e 0,10).

Só agregados, em `docs/fluxos/medicoes/rodizio-forca-2026-12-11.json`. Nenhum peso muda por este teste.

#### Resultado com pares de força parecida (11/12/2026)

Rodado no servidor com `php tools/lances_pares.php --rodizio-forca` (commit `24518dd`, depois do desenho em `b47fab5`), em 4,0 s de CPU e 126 MB. Resultado em `docs/fluxos/medicoes/rodizio-forca-2026-12-11.json`, só agregados.

A força foi medida para 2.124 empresas. Ficaram com força medida dos dois lados 622 dos 702 pares repetidos e 21.505 dos 27.684 placebo.

**A medida de força funciona.** No par placebo, a chance de os dois vencerem no órgão sobe com a semelhança de força: 26% quando a mais fraca tem menos de um quarto da taxa da mais forte, 48%, 64% e 71% quando as duas são quase iguais.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8, #c0392b"}}}}%%
xychart-beta
    title "Os dois vencem no órgão (%), por semelhança de força do par"
    x-axis ["razão < 0,25", "0,25 a 0,5", "0,5 a 0,8", ">= 0,8"]
    y-axis "% das sequências" 0 --> 100
    bar [35, 58, 74, 88]
    line [26, 48, 64, 71]
```

Barras: pares repetidos (17, 123, 174 e 121 sequências); linha: pares placebo (409, 612, 633 e 371).

| Teste | Pares repetidos (obs.) | Pares placebo (obs.) | Bruto: repetidos × placebo | Diferença no mesmo estrato | p | Detectável |
|---|---|---|---|---|---|---|
| **Primária: equilíbrio** | 219 (435) | 1.572 (2.025) | 71% × 53% | **+4,2 pontos** | **0,07** | 8,2 pontos |
| Repartição de itens (secundário) | 515 (6.843) | 13.911 (54.230) | 6,4% × 2,8% | +1,8 ponto | 0,0005 | 1,3 ponto |

**Regra de decisão:** p 0,07 e diferença de 4,2 pontos, abaixo de 5. **Leitura: explicado pela força.** A diferença bruta de 18 pontos cai para 4 quando se comparam pares de força, força média e sequência parecidas. O que sobra não passa do acaso e está abaixo do que o teste conseguiria ver (8 pontos).

O que se lê além da regra:
- **A maior parte da divisão equilibrada é força parecida.** Os pares repetidos se concentram nas faixas de força mais próxima (295 das 435 sequências têm razão de 0,5 ou mais), e é ali que qualquer par divide mais.
- **Sobra um resíduo pequeno na repartição de itens.** Dentro do mesmo estrato, os pares repetidos ainda repartem os itens de uma mesma licitação 1,8 ponto mais que o placebo, longe do acaso. É secundário, e o tamanho é pequeno: cerca de 2 licitações a mais em cada 100 disputadas juntas. Duas empresas que cotam o mesmo preço, de força igual, também empatam item a item por razões legítimas. Não é sinal de cartel sozinho.

**Conclusão do rodízio:** não há revezamento no tempo, e a divisão das vitórias se explica, quase toda, pela força parecida das duas empresas. Fica fora do score. **Nenhum peso foi mudado.**

### Rótulos de cartel: o que existe em fonte aberta (levantado em 11/12/2026)

Ponto 21 da triagem: antes de prometer um rótulo de cartel, saber o que existe. Levantamento feito na web em 11/12/2026, sem baixar arquivos e sem login. "Abri" quer dizer que a página foi aberta; o resto é busca ou inferência e está marcado assim.

| Fonte | Rótulo aberto com CNPJ? | O que se viu |
|---|---|---|
| TCU, licitantes inidôneos (Lei 8.443, art. 46) | **Sim** (abri o dicionário de dados) | Lista em `sites.tcu.gov.br/dados-abertos/inidoneos-irregulares`, com nome, CPF/CNPJ, UF, processo, acórdão, data e fim da sanção. Só decisões transitadas e **vigentes**: o histórico some, como no CEIS. Federal e pequena. Formato do arquivo e licença não conferidos. |
| CADE (cartel, TCC, leniência) | **Não encontrado** | O portal de dados abertos traz só o plano de dados; "Cade em Números" é um painel sem download; a lista de leniências julgadas dá contagem por ano (2007 a 2024), sem CNPJ. Os nomes estão nos votos em PDF. Licença declarada CC BY-ND 3.0 (sem derivações), o que limita o reuso. |
| TCE-RJ | **Não** (abri o portal) | `dados.tcerj.tc.br` tem API com licitações, contratos e compras diretas dos **municípios** (SIGFIS), mas nenhum conjunto de sanções ou de responsáveis. |
| MP-RJ | **Não encontrado** | O portal de transparência traz só as sanções que o próprio MP aplicou a seus contratados. Nenhuma base de ações ou denúncias com CNPJ apareceu. |
| CGU, acordos de leniência | Em parte | Três CSVs de **monitoramento** (compromissos, relatórios, pagamentos). Não é lista de cartel; coluna de CNPJ não conferida. |
| CNJ, condenações por improbidade (CNIA) | Não confirmado | As páginas deram 403. Pelo que se leu em busca, o acesso em massa depende de convênio. |

**Leitura:** não existe, em fonte aberta, um rótulo "cartel em licitação" pronto e com CNPJ. O único acréscimo barato é a lista do TCU, que é de inidoneidade (fraude, não só cartel) e só traz o que está vigente. Um rótulo de cartel de verdade exigiria extrair os representados dos votos do CADE em PDF ou pedir a lista por acesso à informação. Por isso o caminho de mais potência continua sendo o desfecho contínuo (seção anterior), não um rótulo novo. Nada foi baixado nem medido.

### Sócios de empresa punida (11/12/2026)

Ideia do usuário: quem decide são os sócios. Trocar o nome não muda o CNPJ, mas abrir outra empresa muda, e o que liga a empresa nova à antiga são as pessoas. Pergunta: **a empresa cujo sócio já foi sócio de OUTRA empresa punida é mais punida nos 24 meses seguintes?**

Como se mediu (`php tools/teste_retroativo.php --socios`, commit `d12a995`; resultado em `docs/fluxos/medicoes/socios-2026-12-11.json`, só agregados):

- **A pessoa é o par nome + CPF mascarado.** O nome sozinho não liga duas empresas, porque homônimo é comum. Com o CPF mascarado junto, o falso positivo é praticamente nulo.
- **Sem vazamento.** Só conta quem já era sócio na data do corte. Usa a data de entrada da foto atual da Receita, mais as entradas das 16 edições guardadas (2023-05 a 2026-11), que trazem também quem já saiu. O que se perde são sócios que saíram antes de 2023-05. Essa perda só pode esconder efeito, nunca criá-lo.
- A empresa punida (B) tem sanção estadual ou federal (CEIS/CNEP) com data até o corte. A empresa medida (A) é outra, está no universo do teste retroativo e não tem sanção vigente no corte.
- Quatro fatores: `socio_punida` (alguma B); `socio_punida_grave` (B com suspensão, impedimento, inidoneidade ou sanção federal); `socio_punida_admin` (a pessoa administra A); `sucessora_socio` (A foi aberta depois da primeira sanção de B).
- Razão de risco de Mantel-Haenszel nas faixas de número de contratos, como nas outras medições.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Sócio de empresa punida: razão de risco, 3 cortes somados (1 = sem efeito)"
    x-axis ["sócio R1", "sócio R2", "sócio R5", "grave R1", "grave R2", "grave R5"]
    y-axis "razão de risco" 0 --> 7
    bar [1.68, 2.51, 2.64, 4.80, 3.49, 6.04]
```

| Fator, somados | Empresas com o fator (cortes 2022 / 2023 / 2024) | R1 sanção grave | R2 qualquer sanção | R5 fraude |
|---|---|---|---|---|
| `socio_punida` | 45 / 53 / 70 | 1,68 (0,80–3,52); 7 positivas | **2,51 (1,71–3,69); 23 positivas** | **2,64 (1,24–5,61)**; 7 positivas |
| `socio_punida_grave` | 7 / 12 / 22 | **4,80 (2,12–10,8)**; 5 | **3,49 (1,88–6,50)**; 8 | **6,04 (2,35–15,5)**; 4 |
| `socio_punida_admin` | 34 / 40 / 60 | 1,48 (0,62–3,55); 5 | **2,27 (1,45–3,55)**; 17 | **2,79 (1,24–6,28)**; 6 |
| `sucessora_socio` | 6 / 7 / 9 | 5,41 (0,86–33,8); 1 | 3,56 (1,06–12,0); 2 | 15,8 (4,3–58,0); **2** |

("positivas" = empresas com o fator punidas na janela, somadas nos três cortes; a mesma empresa pode contar em mais de um corte.)

Leitura:

- **É o primeiro fator de vínculo que separa a punição futura de modo consistente.** `socio_punida` contra qualquer sanção (R2) dá 2,0, 2,0 e 3,3 nos três cortes, com 23 casos. Os fatores de conluio medidos até aqui não chegaram a isso.
- **Quanto mais grave a punição da outra empresa, mais forte o sinal.** Com B suspensa, impedida ou inidônea, a razão vai para 3,5 a 6 nos três rótulos, e todos os intervalos ficam acima de 1. Mas são só 4 a 8 casos.
- **A sucessora clássica (empresa aberta depois da punição da outra) é rara.** São 6 a 9 empresas por corte e 1 ou 2 punidas. O 15,8 em fraude vem de 2 empresas: indica direção, não tamanho. Ele é coerente com o `sucede_sancionada` da seção R5 (8,7; 2,2–34), que usa outro desenho (publicações no Diário e foto atual).
- **O sinal cresce do corte de 2022 para o de 2024.** Uma explicação possível: as edições guardadas da Receita começam em 2023-05, e para o corte de 2024 elas captam sócios que saíram depois. Com dado mais completo, o sinal aparece mais. Se for isso, o efeito real nos cortes antigos está subestimado. **[não verificado]**
- Limite: são poucos casos de fraude, e a soma dos cortes conta a mesma empresa mais de uma vez (intervalo otimista). Parte das punições pode ser a mesma decisão alcançando as duas empresas do mesmo dono (art. 160 da Lei 14.133). Isso não invalida o fator, porque é exatamente o que ele quer antecipar, mas pode inflar o número.
- Nenhum peso foi mudado. O score já tem `socio_sancionado` (20, sócio pessoa física no CEIS/CNEP) e `sucede_sancionada` (30). A pergunta para o usuário é se `socio_punida_grave` deve entrar como fator, ou somar ao `sucede_sancionada`.

### Placebo de grupo dos sócios: desenho registrado antes de rodar (11/12/2026)

Pergunta, levantada no dossiê para consultor (`docs/consultoria/2026-12-11-socios-de-empresa-punida.md`, seção 7): **o sinal de "sócio de empresa punida" mede herança de comportamento, ou só que a pessoa tem várias empresas?** Quem tem um grupo de empresas tem mais chance de ter uma punida, e o grupo grande contrata mais. Se for só isso, "sócio de outra empresa **não** punida" também deveria dar razão acima de 1.

Regras de pessoa, data e universo iguais às da seção anterior (nome + CPF mascarado; entrada até T; universo de `rt_base`). "Outra empresa" é qualquer outra raiz da base de sócios (14.261 raízes em 11/12/2026, não só as do universo).

- **Grupo de A:** número de outras raízes que partilham com A alguma pessoa em T. Faixas: 0, 1, 2 a 4, 5 ou mais.
- **Teste P (placebo):** entre as empresas **sem** sócio de punida, ter grupo (1 ou mais outras raízes, todas não punidas até T) contra não ter grupo. Faixas de número de contratos, como sempre.
- **Teste G (principal, escolhido agora):** só entre as empresas **com** grupo, `socio_punida` contra o resto, em faixas de número de contratos × faixa do grupo (1; 2 a 4; 5 ou mais). Compara empresas de grupo de tamanho parecido, umas com uma punida no grupo, outras sem.
- Rótulos R1, R2 e R5, janela de 24 meses, três cortes. **Primária: teste G contra R2, três cortes somados** (é o rótulo com mais casos). O resto é secundário.
- Também registrar: o menor efeito detectável de G e P em R2 (Poisson, como no dossiê), e quantas empresas têm grupo por corte.

**Regra de decisão, fixada antes de rodar:**
- **Herança:** G em R2 com razão ≥ 1,5 e limite inferior do intervalo acima de 1, **e** P em R2 com razão abaixo de 1,5.
- **Exposição de grupo:** P em R2 com razão ≥ 1,5 e limite inferior acima de 1, **e** o intervalo de G incluindo 1.
- **Inconclusivo:** qualquer outra combinação. O texto diz qual efeito o teste conseguiria ver.

Nenhum peso muda por este teste.

### Placebo de grupo dos sócios: resultado (11/12/2026)

Rodado no servidor com o desenho acima (commit `534d8cb`, `php tools/teste_retroativo.php --socios`; resultado em `docs/fluxos/medicoes/socios-placebo-2026-12-11.json`, só agregados). Empresas do universo com grupo (alguma outra raiz partilhando pessoa em T): 562, 686 e 860 nos três cortes.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Sócios: o efeito vem da punida, não do grupo (R2, 3 cortes somados; 1 = sem efeito)"
    x-axis ["P: grupo sem punida", "G: punida no grupo, mesmo tamanho de grupo", "original: sócio de punida"]
    y-axis "razão de risco" 0 --> 4
    bar [1.05, 2.52, 2.51]
```

| Três cortes somados | R1 sanção grave | **R2 qualquer sanção (primária)** | R5 fraude |
|---|---|---|---|
| P, placebo: ter grupo, nenhuma punida (1.940 empresas somadas) | 0,95 (0,64–1,41) | **1,05 (0,82–1,34)**; menor efeito detectável 1,4 | 0,70 (0,41–1,22) |
| G, principal: punida no grupo, entre empresas de grupo e volume parecidos (168) | 2,42 (1,04–5,61); 7 casos | **2,52 (1,62–3,93); 23 casos**; detectável 2,1 | 4,42 (1,73–11,3); 7 casos |
| Medição original, sem controle de grupo (seção anterior) | 1,68 (0,80–3,52) | 2,51 (1,71–3,69) | 2,64 (1,24–5,61) |

Corte a corte, R2: G 2,21 (0,87–5,61), 2,10 (0,92–4,83), 2,99 (1,57–5,68); P 0,69, 1,01 e 1,39 (0,97–2,01).

**Taxas brutas de R2** (mesmo JSON, sem estratificar; acrescentadas em 11/12/2026 pelo ponto 4 da triagem do segundo parecer):

| Corte | Sócio de punida | Grupo sem punida | Sem grupo |
|---|---:|---:|---:|
| 2022 | 5 de 45 (11,1%) | 16 de 517 (3,1%) | 98 de 3.003 (3,3%) |
| 2023 | 6 de 53 (11,3%) | 24 de 633 (3,8%) | 86 de 3.184 (2,7%) |
| 2024 | 12 de 70 (17,1%) | 39 de 790 (4,9%) | 91 de 3.565 (2,6%) |
| Somados | 23 de 168 (13,7%) | 79 de 1.940 (4,1%) | 275 de 9.752 (2,8%) |

Na escala absoluta: mais de 4 em cada 5 empresas sinalizadas passam a janela sem nenhum registro de sanção (58 de 70 em 2024). R2 mede **registro de sanção estadual**, incluídas advertência e multa, e não conduta grave; a auditoria das 23 ocorrências mostrou que 10 das 15 empresas só têm advertência ou multa (`docs/consultoria/2026-12-11-socios-de-empresa-punida-triagem-codex.md`). E as 23 ocorrências são 15 empresas em 13 grupos independentes.

**Multiplicidade:** a medição original fez 12 comparações por corte (4 fatores × R1, R2 e R5), 36 nos três cortes e mais 12 somadas; o placebo, 6 nos cortes somados; as variantes, 15. Em cada etapa, só a primária fixada antes de rodar decide.

**Pela regra fixada antes de rodar, o resultado é "herança":** G em R2 ≥ 1,5 com limite inferior acima de 1, e P em R2 abaixo de 1,5.

Leitura:
- **Ter várias empresas não aumenta a punição.** O placebo fica em 1 e teria visto um efeito de 1,4. A crítica "é só tamanho de grupo" (dossiê, seção 7; parecer, ponto 3) não se sustenta.
- **Controlar pelo tamanho do grupo não reduz o efeito** (2,51 para 2,52 em R2). Em R1 e R5 o efeito até sobe, porque a comparação agora é entre empresas que também têm grupo.
- **Continua concentrado em 2024.** G em R2 vai acima de 1 nos três cortes, mas só o de 2024 exclui 1; R5 em 2024 (13,8) vem de 5 empresas. O placebo de 2024 (1,39) fica no limite: um pouco de exposição de grupo nesse corte não está descartado.
- **Limites que continuam:** a regra de vínculo ainda é a ampla (não exige que a pessoa estivesse na punida quando ela foi punida), os casos de extensão pelo mesmo processo não foram tirados, e a soma dos cortes conta a mesma empresa mais de uma vez. São os passos 2 da triagem do parecer (`docs/consultoria/2026-12-11-socios-de-empresa-punida-triagem.md`).
- Nenhum peso mudou.

### Sócios de empresa punida, variantes restritas: desenho registrado antes de rodar (11/12/2026)

Passo 2 da triagem do parecer (`docs/consultoria/2026-12-11-socios-de-empresa-punida-triagem.md`, pontos 1, 2, 5, 6 e 9). Tudo o mais igual à medição original e ao placebo (pessoa, datas, universo, rótulos, janela, três cortes). Dados conferidos antes: saídas de sócio registradas a partir de 09/2023 (11.439 eventos); todas as sanções estaduais (2.512) e as federais trazem número de processo.

Variantes do vínculo A–B:
- **V1, sobreposição:** a pessoa estava em B na data de alguma sanção de B até T: entrada em B até essa data, e nenhuma saída registrada de B antes dela (saída desconhecida antes de 09/2023 conta como presente). Também se conta à parte quem **entrou em B depois** da primeira sanção (o "adquirente de punida"), sem testar.
- **V2, sem extensão:** sai da análise a empresa A que, na janela, recebe sanção estadual com o mesmo número de processo (só dígitos) de uma sanção de alguma B ligada a ela. Registrar quantas saem.
- **V3, dono nas duas:** a qualificação da pessoa é de dono em A e em B (sócio, sócio-administrador, titular, empresário; não administrador sem participação, diretor, presidente, conselheiro), como no fator "dono em comum".
- **V4, só sanção estadual:** B punida só por sanção do SIGA (tira a assimetria da CGU, que apaga as vencidas).
- **V5, restrita:** V1 e V2 e V3 juntas.
- **Cobertura:** por corte, quantas ligações A–B existem, e quantas dependem de pessoa com saída de B já registrada até T.

Comparação: a do teste G (só empresas com grupo, faixas de contratos × tamanho do grupo), e também a original (só faixas de contratos), para cada variante, em R1, R2 e R5.

**Primária, escolhida agora: V5 no teste G, contra R2, três cortes somados.**

**Regra de decisão, fixada antes de rodar:**
- **Sobrevive à restrição:** V5 em R2 com razão ≥ 1,5 e limite inferior acima de 1.
- **Era da regra ampla:** V5 em R2 com razão abaixo de 1,5, e menor efeito detectável de 2,0 ou menos (o teste tinha força para ver).
- **Inconclusivo:** o resto, com o menor efeito detectável dito no texto.

**Adendos, registrados antes de rodar** (triagem do segundo parecer, `docs/consultoria/2026-12-11-socios-de-empresa-punida-triagem-codex.md`, aprovados pelo usuário na sessão "Dossiê de sucessão empresarial e sanções"):
1. **V1:** saída registrada da pessoa **de A** até T também desfaz a ligação (além da saída de B antes da sanção).
2. **Sanção federal grave:** só quando a categoria é impedimento, proibição, inidoneidade ou suspensão (o mesmo critério da ficha). Até aqui toda sanção federal contava como grave. Vale para todas as variantes e para a variante "grave" da medição original, que será reportada de novo com o critério corrigido, ao lado da antiga.
3. **Universo:** contar, por corte, quantas empresas saem do universo por sanção estadual **sem data de fim** (vigência decidida pelo status de hoje, porque não há outra data).

A regra proposta pelo consultor para dar **peso** (R2 ≥ 2,5, limite inferior > 1,5, placebo ≤ 1,2, controle de grupo que não corte o efeito à metade) será reportada ao lado, só como informação para a decisão do usuário. Nenhum peso muda por este teste.

### Sócios de empresa punida, variantes restritas: resultado (11/12/2026)

Rodado no servidor com o desenho e os adendos acima (commits `aaf91f6` e `2057837`; o segundo faz a V5 exigir V1 e V3 **na mesma pessoa e na mesma punida**, e não em pessoas diferentes da mesma empresa; corrigido antes de rodar). Resultado em `docs/fluxos/medicoes/socios-variantes-2026-12-11.json`, só agregados. Rodou em 6 s.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Sócios, teste G contra R2 (3 cortes somados; 1 = sem efeito)"
    x-axis ["original", "V1 sobreposição", "V3 dono nas duas", "V5 restrita (primária)", "placebo"]
    y-axis "razão de risco" 0 --> 4
    bar [2.52, 2.31, 3.28, 2.23, 1.05]
```

Teste G (só empresas com grupo, faixas de contratos × tamanho do grupo), três cortes somados:

| Variante (empresas somadas) | R1 sanção grave | **R2 qualquer sanção** | R5 fraude |
|---|---|---|---|
| Original (168) | 2,42 (1,04–5,61); 7 | 2,52 (1,62–3,93); 23; detectável 2,1 | 4,42 (1,73–11,3); 7 |
| V1, a pessoa estava na punida na punição (111) | 1,56 (0,49–4,99); 3 | 2,31 (1,31–4,07); 14; detectável 2,5 | 4,56 (1,76–11,8); 5 |
| V3, dono nas duas (107) | **2,71 (1,12–6,59); 6** | **3,28 (2,03–5,29); 17**; detectável 2,7 | 4,17 (1,55–11,2); 5 |
| **V5, restrita: V1 e V3 na mesma pessoa e punida, sem extensão (73)** | 1,26 (0,32–4,98); 2 | **2,23 (1,14–4,35); 8**; detectável 3,2 | 5,01 (1,76–14,2); 4 |
| Placebo (1.940) | 0,95 | 1,05 (0,82–1,34) | 0,70 |

Na comparação só por faixas de contratos os números são parecidos (V5 em R2: 2,28; 1,19–4,36).

**Pela regra fixada antes de rodar, o sinal sobrevive à restrição:** V5 em R2 com razão ≥ 1,5 e limite inferior acima de 1.

O que mais saiu:
- **V2 não tirou nenhuma empresa:** nenhuma sanção de A na janela tem o mesmo processo de uma sanção de B. Confere com a auditoria manual das 23 ocorrências de R2 feita na sessão "Dossiê de sucessão empresarial e sanções" (0 extensões por processo; 10 de 15 empresas só com advertência ou multa). A dupla contagem por extensão, que o parecer pôs como P0, não existe nestes dados.
- **V4 é igual à original:** toda B ligada já tinha sanção estadual. A assimetria da CGU não pesa aqui.
- **Adendo 2 (federal grave por categoria) não mudou nada:** "sócio de punida grave" deu os mesmos números (R2 3,49; 1,88–6,50).
- **Adendo 3:** 0, 1 e 0 empresas saíram do universo por sanção sem data de fim. Desprezível.
- **Cobertura:** 50, 64 e 82 ligações A–B por corte; só 8, todas no corte de 2024, dependem de pessoa com saída de B registrada. As saídas antes de 09/2023 continuam invisíveis.
- **"Adquirente" é comum:** 24, 30 e 36 empresas por corte têm uma pessoa que entrou na punida **depois** da punição. Não foi testado (desenho), mas é quase metade das ligações e merece medição própria.
- **Continua concentrado em 2024:** V5 em R2 por corte dá 1,06 (1 caso), 1,83 (2) e 3,19 (5; 1,40–7,30).
- **A V3 (dono nas duas) é a mais forte**, inclusive em R1. Não era a primária, e há 15 comparações nesta tabela; fica como candidata a confirmar, não como resultado.

Regra do consultor para **peso** (só informação): a V5 não passa (2,23 < 2,5; limite inferior 1,14 < 1,5). A V3 passaria (3,28; 2,03; placebo 1,05; o controle de grupo não reduziu o efeito), mas não era a primária. **Nenhum peso mudou.**

### Adquirentes de empresa punida: desenho registrado antes de rodar (11/12/2026)

Pergunta: **a empresa cujo sócio entrou numa empresa já punida, depois da punição, é mais punida?** Na rodada das variantes, 24, 30 e 36 empresas por corte tinham esse caso, quase metade das ligações. É outro mecanismo: não é o dono da punida que leva o comportamento adiante, é alguém que assume uma empresa com passivo (comprador, laranja que entra para "limpar", ou sócio novo que não teve nada com a punição).

Regras de pessoa, data, universo, rótulos e janela iguais às das variantes. **Adquirente:** a pessoa entrou em B (menor entrada) depois da primeira sanção de B, e as duas entradas, em A e em B, são até T.

- **Adquirente:** A tem pelo menos uma ligação de adquirente.
- **Só adquirente:** A tem ligação de adquirente e **nenhuma** ligação V1 (ninguém que estava na punida na punição). Separa os dois mecanismos.
- Comparação do teste G (só empresas com grupo, faixas de contratos × tamanho do grupo) e a por faixas de contratos, em R1, R2 e R5.

**Primária, escolhida agora: "só adquirente" no teste G contra R2, três cortes somados.**

**Regra de decisão, fixada antes de rodar:**
- **Também é sinal:** razão ≥ 1,5 e limite inferior acima de 1.
- **O sinal é de quem estava na punida:** razão abaixo de 1,5 e menor efeito detectável de 2,0 ou menos.
- **Inconclusivo:** o resto, com o menor efeito detectável dito no texto.

Nenhum peso muda por este teste.

### Adquirentes de empresa punida: resultado (11/12/2026)

Rodado no servidor (commit `0e14068`; `docs/fluxos/medicoes/socios-adquirente-2026-12-11.json`, só agregados). Empresas com adquirente: 24, 30 e 36 por corte; só adquirente (sem nenhuma V1): 17, 19 e 19.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Teste G contra R2, por corte: quem assumiu a punida e quem estava nela"
    x-axis ["2022", "2023", "2024"]
    y-axis "razão de risco" 0 --> 4
    bar [2.94, 2.38, 1.79]
    line [1.06, 1.83, 3.19]
```

(Barras: só adquirente. Linha: V5 restrita, da seção anterior.)

Teste G, três cortes somados:

| Variante (empresas somadas) | R1 sanção grave | **R2 qualquer sanção** | R5 fraude |
|---|---|---|---|
| Adquirente (90) | **3,09 (1,13–8,42)**; 5 | **2,44 (1,44–4,13)**; 15 | 4,93 (1,62–15,0); 5 |
| **Só adquirente, sem V1 (55): primária** | **3,24 (1,13–9,31)**; 4 | **2,27 (1,24–4,16); 9**; detectável 2,8 | 2,25 (0,49–10,4); 2 |
| V1, estava na punida (111), para comparar | 1,56 (0,49–4,99); 3 | 2,31 (1,31–4,07); 14 | 4,56 (1,76–11,8); 5 |

Por faixas de contratos só, "só adquirente" em R2 dá 2,41 (1,34–4,35).

**Pela regra fixada antes de rodar, também é sinal:** "só adquirente" em R2 com razão ≥ 1,5 e limite inferior acima de 1.

Leitura:
- **Entrar numa empresa já punida também antecipa punição**, com força parecida à de quem estava nela (2,27 contra 2,31 em R2), e mais em sanção grave (3,24 contra 1,56), com poucos casos.
- **O desenho no tempo é o oposto do da V1.** "Só adquirente" é mais forte nos cortes antigos (2,94; 2,38; 1,79, com 3 casos em cada), enquanto a V5 cresce para 2024. O adquirente não depende das saídas registradas a partir de 2023 (a entrada sempre tem data), então não sofre do problema de cobertura. Isso reforça que a concentração da V1 em 2024 vem, ao menos em parte, da cobertura.
- **Fraude (R5) não acompanha:** só 2 casos. O sinal do adquirente aparece em sanção, não em fraude.
- O que o adquirente é, caso a caso, não sabemos: comprador da empresa, sócio que entra para continuar a operação com outro dono no papel, ou alguém sem relação com a punição. A ficha precisa mostrar a data da entrada diante da data da sanção, como a frase de tempo já em preparação no painel faz.
- Somando os cortes, a mesma empresa conta mais de uma vez; a tabela desta seção tem 9 comparações, e a primária era uma só.
- **Nenhum peso mudou.**

### V3 (dono nas duas) como principal, num corte novo: desenho registrado antes de rodar (11/12/2026)

A V3 foi a variante mais forte na rodada das variantes (3,28; 2,03–5,29 em R2), mas não era a principal. Escolhê-la agora e medir de novo nos mesmos cortes repetiria o número. **A confirmação usa um corte que nenhum teste usou: 1º/1/2025, com janela de 23 meses** (até 1º/12/2026; a última sanção estadual na base é de 02/12/2026). Mesmo código das variantes (commit `0e14068`, `--socios --corte 2025-01-01 --janela 23`), sem mudança nenhuma.

- **Principal:** V3 no teste G (só empresas com grupo; faixas de contratos × tamanho do grupo) contra R2.
- Secundárias: V3 em R1 e R5; V5, V1 e só adquirente no mesmo corte, para ver se o padrão se repete.

**Força do teste, estimada antes:** com o corte de 2024 como referência (41 empresas com V3, cerca de 2,4 punidas esperadas sem efeito), um corte só detecta, com 80% de probabilidade, uma razão de cerca de **3,8** em R2. O efeito somado da V3 (3,28) está abaixo disso: **o mais provável é um resultado inconclusivo**, mesmo que o efeito seja real. A janela de 23 meses, um mês menor, reduz um pouco mais os casos.

**Regra de decisão, fixada antes de rodar:**
- **Confirma:** V3 em R2 com razão ≥ 1,5 e limite inferior acima de 1.
- **Não reproduz:** razão abaixo de 1. O teste não tem força para descartar efeitos de até 3,8, então "não reproduz" não quer dizer "não existe".
- **Inconclusivo:** o resto.

Nenhum peso muda por este teste.

### V3 (dono nas duas) num corte novo: resultado (11/12/2026)

Rodado no servidor com o desenho acima (`docs/fluxos/medicoes/socios-v3-2025-2026-12-11.json`, só agregados). Corte de 1º/1/2025: universo de 4.804 empresas, 959 com grupo; 163 punidas em R2 na janela. Empresas com V3: 58.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Corte de 2025, teste G contra R2 (1 = sem efeito)"
    x-axis ["V3 dono nas duas (principal)", "V5 restrita", "V1 sobreposição", "só adquirente", "placebo"]
    y-axis "razão de risco" 0 --> 4.5
    bar [3.06, 3.61, 4.11, 0.93, 0.96]
```

| Corte de 2025, teste G | R1 sanção grave | **R2 qualquer sanção** | R5 fraude |
|---|---|---|---|
| **V3, dono nas duas (58): principal** | 3,52 (1,28–9,67); 5 | **3,06 (1,55–6,05); 9** | 13,9 (4,2–46,2); 6 |
| V5, restrita (42) | 2,61 (0,82–8,37); 3 | 3,61 (1,81–7,21); 7 | 9,84 (3,30–29,4); 4 |
| V1, sobreposição (63) | 3,91 (1,47–10,4); 5 | 4,11 (2,22–7,61); 11 | 9,91 (3,49–28,2); 6 |
| Só adquirente (24) | 1,25 (0,16–9,62); 1 | 0,93 (0,22–4,01); 2 | 2,78 (0,57–13,6); 2 |
| Placebo de grupo | — | 0,96 (0,67–1,39) | — |

**Pela regra fixada antes de rodar, a V3 se confirma:** 3,06 em R2, com limite inferior acima de 1. Mesmo com força estimada abaixo do efeito, o resultado passou.

Leitura:
- **O padrão de quem estava na punida se repete e fica mais forte** no corte de 2025: V1 4,11 e V5 3,61 em R2, e fraude (R5) com razões de 10 a 14, apoiadas em 4 a 6 casos. Neste corte as saídas de sócio já são conhecidas desde 09/2023, mais de um ano antes, o que é coerente com a explicação de cobertura para a concentração em 2024.
- **O placebo continua em 1** (0,96). Ter várias empresas, sem punida no grupo, não muda nada.
- **"Só adquirente" não se repete:** 0,93, com 2 casos. Nos cortes anteriores ele vinha caindo (2,94; 2,38; 1,79). O sinal do adquirente fica mais fraco e não pode ser tratado como estabelecido.
- **Limite que não estava no desenho:** a janela deste corte (2025 e 2026) cobre 12 meses que também estavam na janela do corte de 2024. Parte das punições contadas aqui já tinha entrado nas medições anteriores, e as empresas se repetem entre os cortes. O corte é novo, mas **a independência é parcial**: a confirmação vale menos do que valeria com dados inteiramente novos. Isso deveria ter sido escrito no desenho e não foi.
- Casos poucos: 9 na principal, de 3 a 11 nas outras.
- **Nenhum peso mudou.**

### Modelo ajustado nos dados, conferido em 2024 (09/12/2026)

Regressão logística com penalidade L2, ajustada nas empresas dos cortes de 2022 e 2023 e avaliada só depois no corte de 2024, que não entrou em nenhuma escolha. Três modelos: **A** só volume (número de contratos e valor), **B** volume e fatores sem o histórico de punição, **C** volume e todos os fatores. Comparados com a fila atual e com o número de contratos sozinho. Fatores com menos de 5 empresas positivas no treino ficam fora: não há como estimá-los. Resultado em `docs/fluxos/medicoes/modelo-2026-12-09.json` e `modelo-estrito-2026-12-09.json`.

AUC no corte de 2024 (1 = ordena perfeitamente, 0,5 = acaso), rótulo de fraude R5, modo completo:

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Fraude em 2024: AUC dentro das faixas de volume (0,5 = acaso)"
    x-axis ["fila sem sanção", "nº de contratos", "A: volume", "B: volume + fatores", "fila com sanção", "C: tudo"]
    y-axis "AUC" 0.4 --> 0.75
    bar [0.516, 0.466, 0.624, 0.627, 0.654, 0.692]
```

| Comparação (2024) | R5 fraude: diferença de AUC (IC 95%) | R1 sanção: diferença de AUC (IC 95%) |
|---|---|---|
| B (fatores sem histórico) − A (só volume) | +0,001 (−0,021 a +0,017) | +0,008 (−0,008 a +0,024) |
| C (com histórico) − A | **+0,029 (+0,005 a +0,055)** | **+0,035 (+0,009 a +0,067)** |
| B − fila atual sem sanção | **+0,135 (+0,036 a +0,228)** | **+0,170 (+0,104 a +0,234)** |
| C − fila atual com sanção | +0,051 (−0,049 a +0,146) | **+0,114 (+0,049 a +0,180)** |

Leitura:

- **Os fatores de cadastro, conluio e compra, juntos, não acrescentam nada ao volume** (B − A perto de zero, nos dois rótulos e nos dois modos). O ganho do modelo C vem todo do histórico de punição.
- Os fatores de conluio que apareceram na seção anterior (`concorrente_ligado_dono`, `concorrente_ligado_contato`, `capital_irrisorio`) **ficaram fora do modelo de fraude**: só 3 empresas positivas com cada um no treino. A razão de risco alta da seção anterior vem de poucos casos e não pôde ser confirmada fora da amostra. Não é prova de que não funcionam; é falta de casos.
- A fila atual perde para um modelo que só olha volume. O motivo é estrutural: a fila não considera o tamanho da empresa, e empresas grandes são mais punidas porque contratam mais. Isso não torna a fila inútil para triagem (ela aponta o porquê de cada empresa), mas mostra que, como ordenação, o volume precisa entrar de alguma forma.
- No topo, os números são pequenos: entre as 50 primeiras do modelo C em 2024, 3 tiveram fraude (6%, contra 0,8% de base). O ganho é real, mas não autoriza tratar o topo como irregular.
- No modo estrito (sem a foto atual da Receita) o resultado é o mesmo: C − A = +0,038 (+0,013 a +0,068) em R5.
- **Conclusão: com os rótulos públicos de hoje, o limite não é cálculo, é número de casos confirmados.** Cerca de 30 fraudes punidas por ano entre 4 mil fornecedores não bastam para estimar fatores raros. Nenhum peso foi mudado.

### Desconto quase nulo sobre o estimado, no teste retroativo (09/12/2026)

Candidato da revisão de 09/12 em `docs/preco-por-item.md`: empresa que venceu licitação com homologado ≥ 98% do estimado, com 2 ou mais participantes. Licitações elegíveis: homologadas nos 3 anos antes do corte, fora de registro de preço (o estimado de ata é teto), valor estimado e homologado preenchidos, um só vencedor (1.357, 1.582 e 1.907 nos cortes de 2022, 2023 e 2024; 16% com desconto abaixo de 2%). Razão de risco de Mantel-Haenszel nas faixas de volume, três cortes somados; a comparação justa é **entre as empresas que venceram licitação elegível**, porque vencer já é sinal de volume.

| Fator, entre vencedores | Empresas (somadas nos cortes) | R5 fraude: RR (IC 95%) | R1 sanção: RR (IC 95%) |
|---|---|---|---|
| Ao menos uma vitória com desconto < 2% | 589 | 0,85 (0,41–1,77) | 0,85 (0,52–1,40) |
| Metade ou mais das vitórias com desconto < 2% (mín. 2) | 170 | 1,15 (0,40–3,32) | 1,21 (0,60–2,46) |

**O candidato não separa nem fraude nem sanção.** Não vira fator. O desconto baixo acompanha a falta de concorrência (tabela da revisão de 09/12), mas a falta de concorrência medida assim não antecipa punição. Medição avulsa no servidor, só agregados; o script não ficou no repositório porque o resultado é negativo.

### Piloto de preço: combustível e papel A4 contra referência (09/12/2026)

Pergunta: dá para dizer ao cidadão se o Estado paga o preço de mercado em itens de unidade inequívoca? Fonte: itens dos contratos do SIGA (`CONTRATOS.zip`, 346.521 linhas de item, arquivo de 09/12/2026), com quantidade e preço unitário. Referência externa do combustível: preço médio de revenda da ANP no Estado do Rio, por mês (`mensal-estados-desde-jan2013.xlsx`). Preço do contrato dividido pela média da ANP no mês da contratação.

**Combustível (gasolina comum, diesel S10 e etanol, posto externo, IDs de catálogo 121406, 121408 e 121407): 339 linhas.** Oito têm o total do contrato no campo do preço unitário (razão de 100 a 44 mil) e saem. Das 331 restantes, **328 são de empresas de gestão de abastecimento por cartão** (Trivale 266, Prime 59, Vibra 3) e só 3 são compra direta, todas a 0,97–0,98 da média.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Combustível no SIGA: preço do contrato / média ANP-RJ do mês (linhas)"
    x-axis ["< 0,80", "0,80-0,95", "0,95-1,05", "1,05-1,15", "1,15-1,30", ">= 1,30"]
    y-axis "Linhas de item" 0 --> 110
    bar [67, 91, 104, 13, 52, 4]
```

O pico entre 1,15 e 1,30 não é sobrepreço. Nos contratos por cartão, o preço do SIGA é o **estimado da ata de registro de preços**, copiado igual em cada adesão: R$ 6,113 em todas as adesões à ata da Trivale de 2022, que é a média da ANP de julho de 2022 (R$ 6,12), antes da queda do ICMS; R$ 6,96 em todas as adesões à ata da Prime de 2023. O órgão paga o preço da bomba em cada abastecimento, e esse preço **não está no SIGA**. Das 69 linhas acima de 1,05, todas são de cartão.

**Papel A4 (resma de 500 folhas, IDs 141369 e 53109): 801 compras, nos anos com 5 ou mais.** Na maioria dos anos, o 10º e o 90º percentil ficam a cerca de 20% da mediana (em 2019: mediana R$ 15,30, p10 R$ 14,25, p90 R$ 18,43). Outras 26 compras, de 5 a 17 vezes a mediana (até R$ 255), são, pelo valor, **caixa com 5 ou 10 resmas**, quase todas em pequenas compras. Sobram 8 compras a 1,5–1,7 vezes a mediana do ano, em quantidades de 20 a 700 resmas: o excesso somado fica em poucos milhares de reais.

Leitura:

- **Combustível pelo SIGA não mede preço pago.** O dado que mede está nos relatórios de transação das empresas de cartão (posto, data, litros e preço de cada abastecimento), que o Estado recebe e não publica. É pedido de acesso à informação, não coleta.
- **Papel A4 funciona tecnicamente** (catálogo limpo, dispersão baixa, a caixa de 10 se reconhece pela razão), mas o dinheiro em jogo é pequeno.
- Nada vira fator nem vai para o site. Medicamento (com o Banco de Preços em Saúde como referência) é o próximo item do piloto, ainda não medido. Medição avulsa, sem script no repositório.

### Piloto de preço: medicamento contra o Banco de Preços em Saúde (09/12/2026)

Continuação do piloto anterior. Fonte: itens de medicamento do SIGA (subelemento 33903007, 33.757 linhas), só **comprimido e cápsula** sem qualificador (não orodispersível, revestido ou de liberação prolongada), em que o preço é por unidade inequívoca. Referência: Banco de Preços em Saúde do Ministério da Saúde, bases anuais compiladas de 2022 e de 2023–2024 (compras públicas de todo o país, com preço unitário), só descrições do tipo "princípio ativo, dosagem" sem outro atributo, com as linhas repetidas removidas (a mesma compra aparece até 14 vezes). Casamento por princípio ativo (palavras em qualquer ordem: "cloridrato de fluoxetina" = "fluoxetina cloridrato"), dose e forma, no mesmo ano; referência = mediana nacional, com 5 ou mais compras.

**1.424 de 2.451 compras de 2022 a 2024 casam** (58%). Elas somam R$ 15,1 milhões; ao preço mediano do BPS, custariam R$ 13,3 milhões: **o Estado pagou 12,8% acima da mediana nacional**.

```mermaid
%%{init: {"themeVariables": {"xyChart": {"plotColorPalette": "#1f5fa8"}}}}%%
xychart-beta
    title "Medicamento (comprimido e cápsula), 2022-2024: preço do SIGA / mediana do BPS"
    x-axis ["< 0,8", "0,8-1,25", "1,25-2", "2-5", ">= 5"]
    y-axis "Compras" 0 --> 900
    bar [101, 816, 397, 101, 9]
```

**110 compras a 2 vezes a mediana ou mais**, com excesso somado de R$ 525 mil (preço menos mediana, vezes a quantidade). 106 delas ficam também acima do 3º quartil do BPS. O excesso é concentrado: orlistate 120 mg, Fundação Saúde, 2022, R$ 3,64 a cápsula contra mediana de R$ 1,60 e máximo nacional de R$ 3,00, soma R$ 330 mil. Mediana da razão por órgão: Fundação Saúde 1,04; Fundo Estadual de Saúde 1,09; Hospital Universitário da UERJ 1,19; FIA 1,70 (compras pequenas).

Conferência à mão dos maiores, contra as linhas do próprio BPS:

- **Espironolactona 25 mg (2023)** e **pregabalina 75 mg (2023)**: a Secretaria de Estado de Saúde comprou a R$ 0,23 e R$ 0,38 no mesmo ano; a Fundação Saúde pagou R$ 0,60 (dispensa especial) e R$ 0,95. É o caso mais forte, porque a referência é o próprio Estado.
- **Mercaptopurina 50 mg (2022)**: um só fabricante no BPS (R$ 3,78 a R$ 4,80); a Fundação Saúde pagou R$ 14,75 a uma importadora, em dispensa especial. Provável importação por falta do produto: explicação legítima a conferir no processo.
- **Ondansetrona 8 mg** e **temozolomida**: o BPS mistura genérico e marca (ondansetrona de R$ 0,20 a R$ 8,83); sem a marca no SIGA, a razão não decide.

Leitura:

- **Medicamento funciona**, ao contrário do combustível: unidade inequívoca, referência pública e anual, e casamento automático de metade das compras de comprimido e cápsula.
- Serve como **contexto na ficha da compra** ("a mediana nacional no ano foi X; o Estado pagou Y em outra compra"), não como fator: genérico contra marca, importação por desabastecimento e compra pequena explicam parte dos desvios, e o SIGA não traz a marca.
- Comparar **com o próprio Estado** (a SES comprou mais barato no mesmo ano) é mais forte que comparar com a mediana nacional, e não depende do BPS.
- Não vai para o site nem para o score sem decisão do usuário. Medição avulsa, sem script no repositório.

**Revisão na implementação (09/12/2026).** O coletor `tools/doerj_preco_medicamento.py --medir` reproduz exatamente os números acima com a regra do piloto, e mostrou um erro nela: a dose do SIGA com vírgula decimal ("0,5 MG", "2,5 MG") era cortada na vírgula, e "2,5 mg" casava com "2 mg". Corrigida a leitura da dose: **1.517 compras casadas, R$ 15,4 milhões, 12,7% acima da mediana; 112 a 2 vezes ou mais, R$ 533 mil de excesso**. A conclusão não muda. Por decisão do usuário (09/12/2026), a comparação virou contexto na ficha do contrato e na da empresa, fora do score.

**Bases de 2019 a 2021 (10/12/2026).** As bases do BPS de 2019, 2020 e 2021 usam outros nomes de coluna ("Descrição", "Unitário", "Nome da Instituição", "Data Compra"); o coletor passou a traduzi-los. Compras de comprimido e cápsula lidas por base: 2019, 42.587; 2020, 23.402; 2021, 13.662; 2022, 21.945; 2023–2024, 20.886. Com as cinco: **2.416 compras do Estado casadas em 2019–2024, R$ 20,7 milhões pagos contra R$ 19,1 milhões à mediana, 8,5% acima; faixas 223 / 1.294 / 710 / 171 / 18; 189 a 2 vezes ou mais, R$ 665 mil de excesso**. Os anos antigos puxam a média para baixo, mas a conclusão é a mesma: o preço típico fica perto da mediana, e o que destoa são poucas compras.

### Benefício fiscal a empresa que doou a eleito: desenho registrado antes de rodar (18/12/2026)

Lacuna: benefício na SEFAZ e na CPPDE, sócios na Receita e doações no TSE já estão nas bases, mas **nenhuma regra junta esses
fatos** quando a empresa só recebe benefício. Os indícios A, B e D da ficha (14.5) só valem para empresa com contrato. O D
exige que o próprio eleito seja sócio. E o cartão de mudança societária (19.5) olha só 180 dias em torno do benefício.

A proposta (T26 no catálogo) **não entra no score**. Aprovada em 18/12/2026, virou um cartão de verificação na ficha (trilha de doação a eleito) e
um filtro em `/painel/beneficios` (`doacao=1`), implementados localmente e ainda não publicados (seção 19.5). O aviso de sobrenome
(A1) ficou de fora.

- **Universo:** raízes com benefício presente na SEFAZ ou com pedido deferido na CPPDE ligado a uma raiz.
- **Data de referência (R):** a mais antiga entre o início de fruição na SEFAZ e o protocolo do pedido deferido na CPPDE.
- **B1:** a empresa, ou um sócio que já era sócio na data da doação, doou a candidato **eleito**. A doação é anterior a R, e R
  cai dentro do mandato do eleito: o mesmo mandato dos indícios A e D (FIC-17 e FIC-20).
- **B2:** o próprio eleito é sócio, com R dentro do mandato.
- **Contexto C1, que não dispara nada sozinho:** um sócio entrou entre a eleição (1º/out) e R.
- **Aviso A1, só no painel e nunca como gatilho:** um sócio tem sobrenome igual a um sobrenome do eleito. Ficam fora os 100
  sobrenomes mais frequentes entre os sócios da base, e partículas como "de", "filho" e "junior".
- **Ordem da lista:** renúncia declarada na CPPDE. É materialidade, não indício.

**Não há rótulo de desfecho.** Não existe lista de benefícios cassados ou anulados para comparar, então esta medição é
descritiva: tamanho da lista, composição e taxa contra as contratadas do SIGA. Não mede razão de risco.

**Regra de decisão, fixada antes de rodar:**
- **Vira proposta ao usuário:** lista de até 60 raízes, que um servidor consegue conferir.
- **Precisa de corte:** mais de 60 raízes. Nesse caso, restringir por cargo (governador e vice, que assinam a política, à frente)
  ou por renúncia antes de propor.
- **Em qualquer caso:** os fatos de uma amostra de 10 itens (data da doação, eleito, mandato, data do benefício) são
  conferidos na fonte antes de qualquer tela. A conferência verifica o dado, não a conduta.

### Benefício fiscal a empresa que doou a eleito: resultado (18/12/2026)

A medição foi rodada no servidor com o desenho acima. É avulsa, sem script no repositório, e só os agregados ficam aqui; a lista
nominal está no dossiê privado. As cargas usadas são a da SEFAZ e a da CPPDE de 16/12/2026 e a do TSE já no banco (2014, 2018,
2022 e 2026).

| Medida | Valor |
|---|---|
| Universo (raízes com benefício presente na SEFAZ) | 1.707, das quais 368 também com pedido deferido na CPPDE |
| Sem data de referência (sem início na SEFAZ nem protocolo deferido) | 261, das quais 4 têm doação a eleito: ficam fora |
| Com cadastro da Receita / com sócios | 1.706 / 1.702 |
| **B1 (doação a eleito, benefício dentro do mandato)** | **11 raízes** |
| B2 (eleito sócio) | 0 |
| C1 (sócio entrou entre a eleição e o benefício) | 1 |
| A1 (sobrenome raro igual ao do eleito) | 3 |
| Ligações por cargo do eleito | deputado estadual 19, deputado federal 13, senador 1, governador 1 |
| Ligações por eleição | 2014: 27; 2018: 2; 2022: 5 |
| Com renúncia declarada na CPPDE | 2 |

**Pela regra fixada antes de rodar, a proposta segue para o usuário.** A lista tem 11 raízes, abaixo do limite de 60.

Leitura:
- **A taxa é maior entre as beneficiárias:** 58 de 1.707 (3,4%) têm alguma doação a eleito, contra 147 de 14.705 contratadas do
  SIGA (1,0%). É descritivo e tem confusão de porte, porque as beneficiárias são em geral indústrias maiores, que doavam como
  pessoa jurídica até 2014. Não mede efeito.
- **A maior parte das ligações é de 2014**, com doação de pessoa jurídica de empresas grandes a muitos candidatos. É o falso
  positivo previsto no catálogo. Doação a deputado é ligação fraca para benefício, porque quem concede é o Executivo. A
  única ligação com governador é de 2014.
- **As duas raízes com renúncia declarada têm o mesmo sócio**, que doou ao mesmo deputado na eleição anterior aos dois
  pedidos. Somam R$ 52,2 milhões de renúncia estimada. É fato de cadastro e de doação, não conclusão, e mostra que o cartão
  precisa juntar as raízes do mesmo sócio.
- **B2 é zero por limite de dado:** o TSE omite o CPF do candidato desde 2026, e o casamento só por nome é fraco demais (como no
  indício D).
- O aviso de sobrenome (A1) não foi conferido em nenhuma das 3 raízes. Aviso não é parentesco.

**Conferência na fonte (18/12/2026), com as 11 raízes em vez de uma amostra de 10.** Cada fato gravado foi comparado com a fonte
pública original, lida de novo para esta conferência:
- **TSE:** todas as doações a eleito das 11 raízes estão nos arquivos de receitas do RJ (2014, 2018 e 2022), lidos no CDN por
  HTTP Range e em memória, com o mesmo candidato, a mesma data, o mesmo valor e o mesmo doador. Para doação de pessoa
  jurídica, a raiz confere; para doação de sócio, conferem os 6 dígitos do CPF e o nome. Todos os candidatos constam como
  eleitos no `consulta_cand` do mesmo ano. Uma primeira rodada deu 4 doações como não encontradas, mas o erro era do script de
  conferência, que lia a entrada sem UTF-8 e quebrava os nomes acentuados; corrigido, as 4 conferem.
- **Sócio que já era sócio:** a data de entrada foi conferida numa fonte independente da nossa carga da Receita (BrasilAPI,
  quadro societário atual). Todas confirmam `era_socio = sim`. Em uma raiz o sócio entrou 5 dias antes da doação, o que é
  compatível com a regra, mas fica como aviso na leitura do caso.
- **CPPDE:** os pedidos deferidos das 4 raízes que têm pedido na CPPDE estão na planilha publicada pela CODIN (resultados até
  23/11/2026), com o mesmo processo, protocolo e resultado. As outras 7 só têm benefício na SEFAZ.
- **SEFAZ:** os 16 registros das 11 raízes estão na consulta pública da SEFAZ-RJ (2.289 registros em 18/12/2026), com o mesmo
  CNPJ, o mesmo processo e o mesmo início de fruição. O serviço devolve a página de desafio ao acesso sem navegador, então a
  consulta foi feita pelo navegador, com o mesmo serviço JSON de `tools/sefaz_beneficios.py --navegador`.

**Resultado da conferência: todos os fatos que a regra usa batem com as fontes.**

O que não foi conferido: parentesco (não há fonte), conduta (não é o objeto) e o aviso de sobrenome. **Nada mudou no score.**
Falta a decisão do usuário sobre o cartão na ficha e o filtro em `/painel/beneficios`.

## 18.5 Como refazer as medições

Cada número acima sai de `python tools/medicoes.py <medição>`, e o resultado gravado na data está em `docs/fluxos/medicoes/` (`capital.json`, `desconto.json`, `participantes.json`). Os testes da ferramenta estão em `tests/test_medicoes.py`. Refazer é rodar o mesmo comando e comparar os dois JSON.

| Medição | Fonte | Recorte |
|---|---|---|
| Capital | tabela `empresa_receita` (capital_social, natureza) e `siga_contrato` válido | maior contrato de R$ 1 milhão ou mais; naturezas listadas em 18.2 |
| Desconto | tabela `pncp_compra` (valor estimado e homologado) | os dois maiores que zero; item a item pela API `/itens/{n}/resultados` |
| Participantes | `PARTICIPANTES.CSV` e `LICITACOES.CSV` do SIGA | CNPJ de 14 dígitos válido; raiz de 8 dígitos por item |
| Concorrentes ligados | `PARTICIPANTES.CSV` cruzado com a tabela `empresa_vinculo` | pares de raízes diferentes no mesmo item |

Os números mudam a cada coleta. Uma diferença grande ao refazer a medição é motivo para rever a regra, não para ajustar o número aqui.

## 18.6 Teste retroativo da fila: como refazer

Desenho, rótulos e regras contra autoengano: [`docs/indicios/teste-retroativo.md`](../indicios/teste-retroativo.md). Os números ainda não foram medidos; esta seção só diz como refazer, e o resultado entra aqui, com gráficos, depois da primeira execução no servidor.

- **Comando** (no servidor, um processo por corte, cada um dentro dos 120 s de CPU): `php <raiz>/tools/teste_retroativo.php > retroativo.json`. Um corte só: `php <raiz>/tools/teste_retroativo.php --corte 2023-01-01 --janela 24`. `python tools/medicoes.py retroativo` imprime este lembrete.
- **O que roda**: `Empresas::comCorte(T, estrito, ...)` refaz o score com cada fonte cortada pela própria data (contratos e licitações do SIGA, Diário, sanções, abertura da empresa, situação cadastral) e a vigência calculada em T. O modo **estrito** desliga os fatores que dependem da foto de hoje da Receita (capital, sócios, vínculos entre empresas, servidores); o **completo** os mantém e é otimista. Revisão humana (`risco_revisao`) é ignorada e o cache do score não é lido nem gravado.
- **Rótulos**: R1 sanção estadual grave (suspensão, impedimento, inidoneidade) efetivada na janela depois de T; R2 qualquer sanção estadual; R3 sanção federal (viciado para cortes antigos: a CGU tira as vencidas). R4 (tomada de contas no Diário) fica de fora: `TomadasContas::daEmpresa` casa por texto, sem filtro de data.
- **Saída**: JSON só de agregados (nenhum nome nem CNPJ): por corte, a taxa de base, quatro scores (estrito e completo, com e sem a família de sanção), as comparações (materialidade, número de contratos), precisão no topo (25, 50, 100 e 200, com Wilson 95% e lift), AUC, taxa por nível e taxa por fator com e sem. Empate na fronteira do topo entra pela parte esperada, sem desempate por valor.
- **Onde guardar**: `docs/fluxos/medicoes/retroativo-AAAA.json` (AAAA = ano da execução), gravado por quem publica. Os pesos testados são os da versão que consta no JSON; nada se ajusta olhando este resultado.
- **Modelo ajustado em 2022 e 2023 e conferido em 2024**: `php tools/teste_retroativo.php --matriz` (JSONL por empresa, sem identificador, não sai do servidor) e `python3 tools/modelo_retroativo.py matriz.jsonl [--estrito]` (saída agregada). Desenho e comandos em `docs/indicios/teste-retroativo.md`, seção 9; resultado na seção "Modelo ajustado nos dados, conferido em 2024". No servidor, rodar um corte por vez com `--corte` e `>>` até a correção do modo sem `--corte`.
- **Provas**: o bloco `retroativo` de `tests/provar_contratacoes.php` (nada de depois de T entra; o estrito desliga a foto atual; corte nulo é igual ao score de hoje) e `tests/test_medicoes.py`.
