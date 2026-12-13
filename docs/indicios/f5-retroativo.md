# F5: teste retroativo com Iebas e Empresa S (08/12/2026)

Pergunta: a fila do Lupa, com as regras em produção (`regras-fp-11`), poria estes dois casos
conhecidos na frente de quem revisa? Comparação com a fila por valor (a linha de base do estudo).
Dados de produção de 08/12/2026: 2.609 empresas e 8.474 contratos na fila.

## Fontes dos casos

| Caso | Fonte primária aberta | Só imprensa |
|---|---|---|
| Iebas, SES, 2020 | MPRJ: ação de improbidade 0955586-86.2023.8.19.0001 (3ª Vara de Fazenda Pública da Capital), contrato emergencial 27/2020, cerca de R$ 835 milhões; alega sobrepreço de cerca de 70% e proposta assinada antes da abertura do processo. <https://www.mprj.mp.br/web/guest/visualizar?noticiaId=141406> | Decisões do TCE-RJ de 27/05 e 08/06/2020 (o número do processo no TCE não foi achado); decreto de 02/06/2020 que afastou o Iebas |
| Empresa S, Fundação Saúde, 2021 a 2023 | Os contratos 146/21 e 177/22 são citados num PDF do MPRJ que não foi lido | Operação do MPRJ de 26/11/2024 (delegado sócio das duas empresas; fraude em licitação); seis contratos sem licitação, cerca de R$ 16,6 milhões (CNN, Band) |

Nada disto é condenação. O teste mede se o painel acharia o caso, não se o caso é culpa de alguém.

## O que os dados do Lupa têm

- **Iebas**: raiz **90000001**. Na Receita a razão social hoje é "Instituto Ebas Saúde" (trocou de nome). No SIGA, 11 contratos, R$ 849,8 milhões. Dez são de 03/04/2020 no mesmo processo (SEI-080001/007073, com sufixos A a I) e um é de 11/03/2020. Tipo no SIGA: "Lei Fed. 13.979/20 art. 4º - Combate Corona Vírus" e "Dispensa - Especial". No Diário, as cinco publicações não têm CNPJ.
- **Empresa S**: são duas raízes do mesmo dono, **90000002** (Serviços Terceirizados) e **90000003** (Segurança e Vigilância). Na Fundação Saúde (FSERJ) há 14 contratos, todos "Dispensa - Especial", de 10/2021 a 10/2023. Os da Serviços Terceirizados são quatro, um a cada seis meses: 30/03/2022, 28/09/2022, 27/03/2023 e 28/09/2023, de R$ 3,3 a 3,7 milhões cada. O contrato 146/2021 citado pelo MPRJ está no Diário e no SIGA (SEI-080007/006484/2021).

## Onde o score os põe

| Caso | Fila por score | Fila por valor | Fatores que pontuam |
|---|---|---|---|
| Iebas (90000001) | 92º de 2.609, médio, 30 pontos | **11º** | só `sancao_vigente` (inidoneidade de 2025, município de São Paulo, no CEIS) |
| Empresa S Serviços (90000002) | 635º, baixo, 15 | 562º | `socio_mesmo_orgao` |
| Empresa S Segurança (90000003) | 646º, baixo, 15 | 620º | `socio_mesmo_orgao` |
| Contratos da Empresa S | seis na fila, todos baixos (8 pontos), do 2.531º ao 4.116º | | só `contratacao_direta` |
| Contratos do Iebas | **nenhum na fila** | | |

**Resultado: nos dois casos a fila por valor chega antes do score.** O score não ajudou aqui. A F5 não confirma a meta do estudo para estes casos. Com dois casos não se mede precisão@20: o resultado vale como diagnóstico, não como métrica.

## Por que o score não viu (lacunas achadas)

1. **O emergencial depende de uma marca que o SIGA quase não usa.** `emergencial = 'S'` aparece em só 322 contratos. "Dispensa - Especial" tem 9.751 contratos (R$ 28,2 bilhões), todos com `emergencial = 'N'`. A recontratação de seis em seis meses, que é o padrão da Empresa S e o da Lei 8.666, art. 24, IV (180 dias, vedada a prorrogação), não aciona `emergencial` nem `emergencial_irregular`. Medido em produção: **50 pares fornecedor-unidade** têm três ou mais "Dispensa - Especial" seguidas, com 150 a 210 dias entre uma e a seguinte (R$ 1,15 bilhão). A Empresa S Serviços está entre eles. A Fundação Saúde e o Fundo Estadual de Saúde concentram os casos.
2. **A dispensa da Covid não conta como contratação direta.** O tipo "Lei Fed. 13.979/20 art. 4º" (252 contratos, R$ 1,76 bilhão) não casa com `/dispensa|inexigibilidade/`.
3. **Contrato do Diário sem CNPJ não entra na fila de contratos.** As publicações do Iebas não trazem CNPJ. O SIGA tem os contratos, com o processo, mas a fila de contratos parte do Diário.
4. **A troca de nome apaga a memória.** O nome na Receita hoje não é o do caso. Quem procura "Iebas" pelo nome da Receita não acha. O SIGA e o Diário ainda têm o nome antigo.
5. **Processo partido no mesmo dia.** Dez contratos do mesmo processo, na mesma data e de mesmo valor (R$ 83,6 milhões cada, sufixos A a I), não geram nenhum sinal. Pode ser legítimo (um lote por hospital), mas é o tipo de coisa que quem fiscaliza quer ver.

## Propostas (para decisão; nada mudou no código)

- **P1, sinal "dispensa em série":** três ou mais "Dispensa - Especial" seguidas do mesmo fornecedor na mesma unidade, de 150 a 210 dias entre uma e a seguinte, entram como `emergencial_irregular` (ou um fator próprio). São 50 grupos: cabe conferir o topo antes de pontuar, como se fez com os outros fatores novos.
- **P2:** o tipo 13.979/20 passa a contar como contratação direta.
- **P3:** contrato do SIGA sem par no Diário entra na fila de contratos (hoje só a de empresas usa o SIGA puro).
- **P4:** a ficha mostra os nomes antigos (SIGA e Diário) ao lado da razão social atual.

Depois de P1 a P3, repetir este teste. A medida decide o passo seguinte.

## Depois de P1 a P3 (`regras-fp-12`, publicado em 08/12/2026)

Rodado com os dados de produção numa cópia isolada antes de publicar: 231 MB de pico e 14 s (empresas e contratos).

| Caso | Antes (score / valor) | Depois (score / valor) | O que mudou |
|---|---|---|---|
| Empresa S Serviços (90000002) | 635º / 562º, baixo | **95º** / 584º, médio (35) | `dispensa_em_serie` (A) junto do dono em comum (B); o contrato só no SIGA entra na fila (435º, médio) |
| Empresa S Segurança (90000003) | 646º / 620º | 725º / 647º, baixo | não forma cadeia: intervalos e objetos variam |
| Iebas (90000001) | 92º / 11º | 124º / 11º, médio | nada: os sinais do caso (sobrepreço, proposta antes do processo) não estão nos dados do Lupa |

Fila em produção: empresas 2.609 → 2.671 (alto 10 → 18); contratos 8.474 → 9.186 (alto 112 → 267, médio 183 → 621), dos quais 657 só do SIGA (155 em alto, quase todos por sanção na data da contratação). `dispensa_em_serie` marca 117 empresas e 539 contratos.

Leitura: o P1 recuperou um dos dois casos (a Empresa S Serviços passou da fila por valor). O Iebas segue fora do alcance: a fila por valor o acha antes, e continuará achando enquanto o Lupa não tiver preço por item ou datas do processo. No topo da `dispensa_em_serie` aparecem também operadoras de telefonia (Telemar, Oi, TIM), cujo serviço contínuo costuma ter explicação; acompanhar como falso positivo provável.
