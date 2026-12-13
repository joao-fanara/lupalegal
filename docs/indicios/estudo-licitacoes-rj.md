# Estudo de licitações do RJ: o que ele traz para o Lupa Legal

Data: 08/12/2026. Fonte: `C:\projetos\estudo-corrupcao-licitacoes-rj` (relatório, dossiê, método técnico,
corpus de 22 casos, motor em Python com 25 regras, kit de fiscalização, parecer de validação de 08/12/2026)
e a skill `triagem-licitacoes-rj` (ficha, triagem, validação).

## Status do material: recebido, não verificado

O estudo foi gerado por outro modelo (DeepSeek) a pedido do usuário. Pela regra 1 do `CLAUDE.md`, entra
assim:

- **Usa direto:** método que se confere pela lógica. Inclui a taxonomia de mecanismos, as exclusões, os
  negativos difíceis, a ficha de revisão e o protocolo de validação (precisão@K, corte temporal e "não
  avaliável" em vez de negativo).
- **Confere antes de usar:** número, caso, URL e citação de lei ou acórdão. Nenhum caso do corpus aparece
  no painel como referência antes de a fonte primária ser aberta. Os limites de 2025 e 2026 já batem com
  `Empresas::limiteDispensa` (o estudo errou o de obras de 2025: R$ 125.450,00 no lugar de R$ 125.451,15).
- **O parecer do próprio pacote** diz que o "5/5" mede cenários montados, não desempenho. Só 2 das 5
  âncoras disparam todos os sinais do protocolo escrito. O motor deles não deve ser copiado: o que se
  aproveita são as regras e as contraprovas.

## O pedido do usuário

> Hoje o Lupa exibe passivamente os números públicos e, eventualmente, mostra pequenos indícios. Quero
> trazer elementos que nos ajudem a ser mais assertivos.

Assertivo, aqui, não significa mais alertas. Significa que cada item do topo da fila:

1. junta **mecanismos independentes** (convergência), e não pontos somados de um mesmo fato;
2. traz o **cálculo reproduzível** e a fonte de cada número;
3. já diz qual é a **explicação legítima mais provável**, se ela foi checada e **que documento a
   resolveria**;
4. termina em uma **ação**: pedir informação, arquivar com motivo ou encaminhar com minuta.

O estudo fornece exatamente essas peças: as três perguntas, os negativos difíceis, a ficha e o kit.

## O que o Lupa já tem e o estudo não tinha

O Lupa já está à frente do protótipo em dados reais: SIGA desde 2011, Diário desde 2019, CEIS/CNEP,
Receita com QSA e linha do tempo societária, PNCP, TSE. Já tem score por empresa e por contrato,
sucessão de sancionada, servidor sócio, emergencial recontratado e prazo curto. Também já tem
pseudonimização e o registro de falsos positivos. O estudo não conhece nada disso. Vale para os dois
lados: **não refazer** o que já existe.

## Conferência do fracionamento atual contra as contraprovas do parecer

Código em `app/Empresas.php`: `fatoresSiga()`, a partir da linha 1449, e `limiteDispensa()`, linha 1436.

| Contraprova do parecer | Lupa hoje | Situação |
|---|---|---|
| Obra com teto de compra (incisos I e II misturados) | Separa obra de compra por `categoriaObjeto`; objeto genérico vale como compra | Parcial: o próprio comentário admite "pode acusar a mais" |
| Mesmo fornecedor, ramos distintos (água mineral e limpeza) | Agrupa raiz + unidade + ano + regime + obra/compra, **sem ramo** | **Falso positivo possível** |
| Mesmo material, fornecedores diferentes (papel A4) | Só agrupa por fornecedor | **Falso negativo**: o fracionamento entre fornecedores não é visto |
| Retificação somada duas vezes | Não verificado se o SIGA repete linha | Testar |
| Nota inflada pelo tamanho do lote | Score por raiz, independente | OK |
| Ano sem limite conhecido | 14.133 depois de 2026 usa o de 2026 (`min(2026, ano)`) | Deve virar "não avaliável" a partir de 2027 |
| Igualdade no teto | `v > limite` descarta; `v == limite` entra como candidata | A lei diz valor **inferior**: um contrato igual ao teto já fica fora da dispensa, e soma igual ao teto já passa |

## Plano em cinco frentes, ordenado pelo ganho em assertividade

### F1. Base firme: corrigir o que pode acusar errado

Fracionamento por **ramo** (categoria do objeto, depois CNAE do fornecedor), dentro e **entre
fornecedores** da mesma unidade. Igualdade no teto, "não avaliável" sem limite vigente e
deduplicação. Cada contraprova do parecer vira teste fixo. Nenhum peso muda nesta frente.

### F2. Convergência: o nível "alto" passa a exigir dois mecanismos

É a decisão 5 pendente em `docs/indicios/README.md` (TCU Ac. 1.798/2024), agora com o argumento do
estudo. Os fatores são agrupados nas três perguntas:

- **A. Deveria ter sido licitado?** Fracionamento, emergencial irregular, prazo curto, contratação direta.
- **B. Quem está por trás?** Sanção, sucessão, sócio comum, contato comum, servidor sócio, recém-aberta,
  situação cadastral.
- **C. Está caro, ou cresceu demais?** Pago acima, aditivos, escalada, concentração.

"Alto" só com pelo menos duas perguntas respondidas. A materialidade (`valor_alto` e `valor_medio`)
sai da soma e vira desempate, o que é a decisão 3 pendente. Assim a fila "por valor" serve de
**linha de base** para medir se o score ajuda (validação da skill).

### F3. Ficha de caso acionável: o dossiê que está pendente no roadmap

Para cada fator, três campos fixos tirados dos negativos difíceis e da ficha da skill:

- **explicação legítima mais provável** (parcelamento por lotes, emergência com decreto, adesão a ata,
  grupo econômico que disputa de fato, serviço continuado prorrogado);
- **documento que resolve** (estudo de parcelamento, decreto de emergência, ata, PCA);
- **andamento**: não avaliável, em revisão, explicado ou inconsistente após revisão.

Saídas geradas pelo painel, sempre como **minuta para revisão humana**:

- **pedido de informação** (LAI) com processo, período, divergência e documento pedido;
- **minuta de representação ao TCE-RJ** e **notícia de fato ao MP-RJ**, a partir do kit, só com
  fatos, anexos e contraprova já buscada.

O envio nunca é automático. O Lupa trata do Poder Executivo estadual, então o destino é o TCE-RJ. O
TCMRio só entra para a capital, que o Lupa não cobre.

### F4. Sinais novos com dados que já estão no banco

| Sinal (estudo) | Dado no Lupa | Observação |
|---|---|---|
| B5 CNAE incompatível com o objeto | `empresa_receita.cnae` + objeto do SIGA | Mapa por seção CNAE e palavra-chave, nunca lista fixa (falso positivo do estudo). Primeiro fora do score |
| A2 valor colado no teto (85% a 99,9%) | SIGA | Só como composto do fracionamento |
| A9 fatias em até 90 dias | SIGA | Reforça o fracionamento, não pontua sozinho |
| B8 sócio PJ que também é fornecedor | `empresa_socio` | Cadeia de até 2 níveis |
| N1 e N3 camada normativa | **Atos do próprio Diário** | Decreto estadual que regula o art. 75, cria unidade gestora ou exclui despesa do somatório, cruzado com pico de dispensas da unidade nos 90 dias seguintes. Nenhum outro observatório tem isso |

Ficam fora, por falta de dado: rodízio, perdedor crônico, licitante único e proposta de cobertura
(sem participantes de certame), além de preço contra CATMAT.

### F5. Prova de que ajuda

Backtest com dados da época sobre casos estaduais cuja fonte primária for aberta e conferida.
Candidatos: Iebas (SES, 2020) e Empresa S (Fundação Saúde, 2021 e 2022), ambos dentro da janela do
SIGA e do Diário. Medidas, todas contra a fila por materialidade, com o mesmo orçamento de revisão:

- precisão@20 contra a revisão da CGE-RJ (`docs/indicios/cge-rj.md`) e contra `risco_revisao`;
- recuperação no décimo superior.

As metas do estudo (precisão@20 ≥ 0,50; até 20% de negativos difíceis no nível alto) são **propostas**,
não resultados.

## Linguagem: o que entra no manual

Adotado do estudo e já compatível com `docs/falsos-positivos.md`:

- "contrato com 3 sinais de fracionamento, 2 contraprovas não verificadas", nunca "empresa suspeita";
- "controlador presumido", nunca "beneficiário final";
- dado ausente é "não avaliável", nunca "limpo".
