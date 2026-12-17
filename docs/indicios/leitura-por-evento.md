# Leitura por evento (especificada em 17/12/2026)

Terceiro recorte do método (`metodo.md`, seção 9), depois da empresa e do órgão. Os requisitos (RF-EVT-1 a RF-EVT-8) estão em
[REQUIREMENTS.md](../../REQUIREMENTS.md), a decisão de arquitetura (AD-EVT-1) em [ARCHITECTURE.md](../../ARCHITECTURE.md) e a entrega em
[STEPS.md](../../STEPS.md). Este arquivo guarda o que não mora lá: o que foi medido antes de especificar, a unidade de análise e a tabela de sinais.

## O que foi medido antes de especificar (produção, 17/12/2026)

- 1.763 contratos do SIGA desde 2021 têm termo de evento no objeto (evento, edição, feira, festival, congresso, semana, expo, fórum,
  patrocínio, cota, estande), somando R$ 1,24 bilhão.
- **Extrair o nome do evento do texto não funciona sozinho.** Uma expressão regular ("evento X", "edição do X", "participação no X")
  achou nome em só 302 dos 1.763. Agrupar por par de palavras raro achou o Rio Innovation Week (9 unidades, 22 contratos,
  R$ 104,5 mi), o Rio+Agro (3 unidades) e eventos no Píer Mauá e no Vale do Café. Mas a maior parte dos 275 grupos é vocabulário
  de contrato: "sob demanda", "registro de preços", "pregão eletrônico", "dia de maio".
- Por isso o evento não é inferido sozinho: **a máquina propõe e uma pessoa confirma**. Agrupar errado, por exemplo juntar dois
  festivais diferentes num município, cria um achado falso. Uma confirmação humana por evento é barata, porque são dezenas de
  eventos por ano e não milhares.

## Unidade de análise

**Evento** é uma entrada do catálogo `app/dados/eventos.json` (JSON, publicado com o código: o servidor não lê `docs/` nem tem leitor de YAML):

```json
{ "id": "rio-innovation-week", "nome": "Rio Innovation Week",
  "apelidos": ["rio innovation week", "riw"],
  "organizador": null, "fonte_organizador": null,
  "confirmado_por": "revisão de estudo de caso", "confirmado_em": "2026-12-17" }
```

Os apelidos casam no objeto normalizado (minúsculas, sem acento, "x + y" vira "xy", o que não é letra nem dígito vira espaço) **com fronteira de
palavra**: "riw" casa "Espaço na RIW 2025" e não casa "triwall". O organizador só se preenche com fonte (site oficial, contrato, carta de
exclusividade). `confirmado_por` nunca leva nome de pessoa (o repositório é público).

**Edição** é o ano civil da contratação (`data_contratacao`). Contratos de dezembro para evento de janeiro ficam na edição do ano da
contratação: a regra é simples, e a página mostra as datas.

**Contrato do evento** é um contrato do SIGA, sem os cancelados, cujo objeto normalizado contém um apelido. O fornecedor pode ser
qualquer pessoa jurídica. Ente público e estatal aparecem na página, mas não entram nos sinais, pela mesma regra de universo do órgão
(`raizesPrivadas(true)`).

## Candidatos (proposta automática)

Toda semana, o cron lista **candidatos a evento** no relatório semanal, sem gravar nada no catálogo:
- um par de palavras do objeto, normalizado, que seja raro no SIGA inteiro (aparece em 40 contratos ou menos, de qualquer tipo);
- que apareça em contratos de categoria evento ou patrocínio (`Empresas::categoriaRamoObjeto`) de 2 ou mais unidades, num intervalo
  de 18 meses;
- e que não esteja na lista de vocabulário de contrato (`app/dados/eventos-vocabulario.txt`, que nasce com os termos genéricos medidos acima e
  cresce quando alguém descarta um candidato).

Para cada candidato, o relatório mostra o termo, as unidades, os fornecedores, o valor e três objetos de exemplo. Quem confirma
copia o candidato para o `eventos.json` ou acrescenta o termo ao vocabulário. A confirmação é só um commit no repositório; não há tela
de edição.

## Sinais por edição

Mesmo princípio do método: fato, raridade, explicação legítima e documento que decide, família. Padrão é ter pistas de 3 ou mais
famílias na mesma edição. A raridade é medida entre as edições de todos os eventos do catálogo, com o corte dos 10% mais altos.
Enquanto o catálogo tiver menos de 30 edições, o corte não é calculado: o achado fica como anotação, com o número, e o relatório
explica por quê.

| Família | Sinal | Pista quando | Explicação legítima | Documento que decide |
|---|---|---|---|---|
| compra dispersa | número de unidades com contrato na mesma edição | entre os 10% mais altos | presença conjunta decidida pelo governo, com cada órgão pagando a sua parte | ato de coordenação central (Casa Civil, SEDEICS) ou a ausência dele |
| modalidade | parte do valor da edição em inexigibilidade ou dispensa | entre os 10% mais altos | quem comercializa o espaço ou a cota é exclusivo (art. 74 da Lei 14.133; art. 30 da Lei 13.303) | carta de exclusividade e quem a emite |
| preço | variação do preço unitário (R$ por m², por cota ou por inscrição, quando o objeto traz a quantidade) entre edições, e dispersão entre unidades na mesma edição | variação de 50% ou mais entre edições seguidas, ou diferença de 20% ou mais entre unidades na mesma edição | tabela pública do organizador, reajustada, com montagem incluída | tabela de preços para expositores privados da mesma edição e a pesquisa de preços de cada processo |
| fornecedores | parte do valor paga a fornecedor em padrão vigente na leitura por empresa | entre os 10% mais altos | o fornecedor em padrão pode ter explicação própria (ver a ficha) | a ficha do fornecedor |
| exclusividade | mais de um fornecedor que vende espaço ou cota na mesma edição, ou troca de fornecedor entre edições seguidas | sempre pista (raridade mostrada) | montadora e organizadora diferentes; troca de contrato entre o organizador e a montadora | as cartas de exclusividade lado a lado |

O preço unitário só é calculado quando o objeto traz a quantidade (m², cotas, inscrições). Quando não traz, o achado de preço diz
isso, e o documento a pedir é o processo com a área. **Não se deduz a área do preço**: no dossiê, a área deduzida aparece marcada como
estimativa. Na leitura, ela não entra.

## Onde aparece para o usuário (painel restrito)

1. **Página do evento** (`/painel/evento/<id>`):
   - o grau da edição mais recente e as famílias;
   - uma tabela por edição: unidade, fornecedor, data, modalidade, valor, quantidade e preço unitário quando houver;
   - os achados nas quatro partes, os documentos a pedir e uma minuta de LAI endereçada a cada unidade da edição.
2. **Alertas:** lista "Eventos com padrão", vigentes e encerrados separados como na leitura por empresa.
3. **Ficha da empresa e página do órgão:** "Contratos em eventos do catálogo", com link para cada evento.
4. **Relatório semanal:** eventos que viraram padrão, candidatos a evento e edições novas de eventos já no catálogo.
5. **Dossiês** (`/painel/dossies`): lista e leitura dos dossiês guardados no servidor, fora do git (os estudos de caso nominais não vão ao repositório público), em HTML do servidor. Os dossiês são texto escrito com IA a partir dos dados do Lupa, ainda não revisado por pessoa. O topo da página diz isso, com a
   data de cada dossiê. Os links do dossiê para empresa, órgão e evento levam às páginas do painel.

Tudo em HTML do servidor, acessível e sem JS obrigatório, como o resto do painel.

## Fora do escopo

- Saber quem organiza o evento e a área total de exposição exige fonte externa (site oficial, imprensa, carta de exclusividade). O
  catálogo guarda o organizador só com fonte, e a leitura não infere.
- Valor efetivamente pago: o SIGA não traz `valor_pago` para a maioria desses contratos (limitação já registrada no dossiê).
