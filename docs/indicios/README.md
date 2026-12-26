# Banco de indícios de fraude em contratação pública

Pedido do usuário em 26/11/2026: o sistema tem de saber **o que cada cruzamento significa** e procurar **o dado certo no lugar
certo**, para que os apontamentos fiquem mais assertivos e menos especulativos.

| Arquivo | O que tem |
|---|---|
| [catalogo.yml](catalogo.yml) | 23 tipologias: como o fraudador opera, sinais, dado e onde está, regra, falsos positivos, grau de evidência e referências |
| [lacunas.md](lacunas.md) | Cada fator do score contra a literatura, e os indícios fundamentados que o portal ainda não tem |
| [fontes.md](fontes.md) | Bases candidatas (preço por item, execução financeira, servidores, capital e CNAE, licitantes, RAIS, SIAPE, TCU, CNJ): o que foi conferido e o veredito |
| [juscraper-tjrj-piloto.md](juscraper-tjrj-piloto.md) | Plano e primeiros resultados do piloto de decisões do TJRJ por empresa: o que o juscraper entrega, Round 0, confirmação de parte pelo ComunicaCNJ, amostra, métricas e critérios de descarte (contexto, fora do score) |
| [juscraper-tjrj-resultados.md](juscraper-tjrj-resultados.md) | Resultados do piloto de 20 empresas: 107 decisões, 35 partes confirmadas em 5 empresas, 11 sem documento; decisão de fase 2 como contexto |
| [cge-rj.md](cge-rj.md) | Como a CGE-RJ trabalha e o que encontra (acervo do SISGED), o teste do score contra os casos dela e onde o portal pode ajudar |
| [gabaritos-metodologia.md](gabaritos-metodologia.md) | Como medir, com casos documentados por órgãos de controle, se o sistema teria mostrado o fato antes; nada muda o score |
| [gabaritos-revisao-humana.md](gabaritos-revisao-humana.md) | Roteiro e ficha para uma pessoa conferir um caso antes da medição |
| [clausulas-habilitacao.md](clausulas-habilitacao.md) | Teste isolado: regras que leem exigência de habilitação em edital, medidas e limites; por que o HelBERT não foi adotado |
| [clausulas-revisao-humana.md](clausulas-revisao-humana.md) | Plano para duas pessoas rotularem 30 ou mais editais do Rio, com desempate, antes de qualquer taxa |
| [clausulas-criterios.md](clausulas-criterios.md) | Meta e contas das cláusulas, registradas antes da medida às cegas |
| [clausulas-rodada-2.md](clausulas-rodada-2.md) | Causas dos erros da primeira medida, correções pequenas e o que fica para revisão humana |
| [siga-foto-datada.md](siga-foto-datada.md) | Proposta e teste isolado: guardar fotos datadas do SIGA; fora do cron |
| [siga-valor-pago.md](siga-valor-pago.md) | Por que o valor pago do SIGA para em 2023 e o que isso limita |
| [sombra-clausulas.md](sombra-clausulas.md) | Modo sombra: segunda leitura das cláusulas de habilitação, isolada do aplicativo; pronta, não implantada |
| [validar.py](validar.py) | Confere a estrutura do catálogo e que todo fator de `app/Empresas.php` tem tipologia (`python docs/indicios/validar.py`) |

Nada nesta pasta muda o score. Mudança de fator, peso ou limiar continua exigindo decisão do usuário e registro em
[falsos-positivos.md](../falsos-positivos.md).

## Método

**Fontes pesquisadas** (26/11/2026): TCU (Referencial de Combate a Fraude e Corrupção, 2018; acórdãos; guia de licitações e
contratos), Transparência Brasil (método adaptado de auditores da CGU, 2019), Lei 14.133, Lei 8.666, Lei 12.846 e Código Penal,
STJ (Súmula 645), operações MPRJ, CGU e PF, OCDE (bid rigging, 2009), Banco Mundial (Warning Signs), Open Contracting
Partnership (Red Flags, 2024), Fazekas, Tóth e King (índice de risco de corrupção), FMI (2022), Decarolis e Giorgiantonio
(2022), estudos brasileiros (UnB, UFU, UFF/MPF, CADE/Ipea) e projetos de código (Cardinal, Serenata de Amor, Rede CNPJ,
socios-brasil, Querido Diário, Pelican, DIGIWHIST). Notas completas da pesquisa, com o que foi e o que não foi aberto, ficaram
nas notas da sessão; o que importa está no catálogo.

**Grau de evidência da tipologia** (`evidencia`): o mais forte entre as referências.

| Grau | Quando |
|---|---|
| `lei` | texto legal que veda ou define a conduta |
| `jurisprudencia` | súmula ou acórdão com tese (TCU, STJ, STF) |
| `auditoria` | decisão de caso, relatório ou guia de órgão de controle, operação com o modus operandi descrito |
| `estudo` | estudo empírico com dados |
| `opiniao` | checklist de especialista sem validação (OCDE 2009, boa parte da lista da OCP) |

**Validação do sinal** (`validacao`): se há prova de que o sinal acerta fraude. `forte` só contra casos apurados; `media` contra
um desfecho independente (preço, lucro); `fraca` só coerência interna; `nenhuma`. Grau de evidência e validação são coisas
diferentes: fracionamento é vedado em lei (`lei`) e nenhum estudo mediu quantas vezes o sinal acerta (`nenhuma`).

**Referência conferida** (`conferido: true`): o documento ou uma reprodução fiel foi aberto e lido. `false`: só resumo de busca
ou leitura indireta; não pode ser citado na ficha como fundamento sem abrir antes.

**Regras do projeto aplicadas:** nenhum fato sem fonte; o que não foi conferido está marcado; resumo com palavras próprias,
sem trechos longos; nenhum nome de pessoa investigada.

## Licenças dos projetos de código

| Projeto | Licença | Uso aqui |
|---|---|---|
| Cardinal (open-contracting/cardinal-rs) | MIT | Especificação e limiares dos indicadores R003, R018, R048 (e os de lance, se houver dados). Pode ser portado citando a origem |
| Serenata de Amor / Rosie | MIT | Regra de empresa irregular **na data do gasto** (T06) |
| Rede CNPJ (rictom) | MIT | Modelo de grafo de sócios, se o portal precisar |
| socios-brasil (turicas) | LGPL-3.0 | Só referência de esquema e tabelas de código |
| DIGIWHIST | CC BY-NC-SA 4.0 (declarada no README) | Só ideias; não copiar código |
| TCU Alice, CGU (ODP, Malha) | Sem código público | Nada a reaproveitar; descrição só em notícias e trabalhos acadêmicos |

## Proposta de integração no núcleo

Objetivo: a ficha e as filas mostram, ao lado de cada apontamento, **o fundamento** (tipologia, grau, referência) e **o falso
positivo conhecido**, tirados de um só lugar.

1. **O catálogo é a fonte.** `docs/indicios/catalogo.yml` fica como está; cada fator do score aparece em exatamente uma
   tipologia (`validar.py` garante, e entra no pipeline local e no CI).
2. **O PHP lê JSON, não YAML** (o PHP local não tem a extensão `yaml`; o da HostGator não foi conferido, e JSON evita depender dela). Um passo de build (`python docs/indicios/validar.py
   --json app/indicios.json`, a acrescentar) gera o JSON junto com a validação, e o JSON entra no commit e na publicação.
3. **`Empresas::fundamento(string $fator): ?array`** lê o JSON (em cache estático) e devolve tipologia, grau, validação, a
   primeira referência conferida e os falsos positivos. Os pesos ficam onde estão: o catálogo explica, não pontua.
4. **Na ficha, no painel e em `contratos-risco`**, cada fator ganha uma linha "Fundamento: Lei 14.133, art. 75, §1º (lei;
   validação: nenhuma)" e um "Pode ser falso quando: ..." recolhido. O pacote para a IA (`pacoteIa`) leva o mesmo texto.
5. **Validação local:** a página de falsos positivos passa a mostrar, por fator, a taxa de falso positivo entre os casos
   revisados, e o número vai para o catálogo como `validacao_local` quando houver casos suficientes.

Custo estimado: um script, uma função e três views. Nenhuma tabela nova.

## Proposta priorizada

**Sem decisão do usuário (só documentação e exibição):** itens 1 a 4 da integração acima.

**Correções de calibragem com o dado que já existe** (mudam o score: cada uma pede decisão e registro em `falsos-positivos.md`):
(Os itens 1 a 3 foram aplicados em 26/11/2026, com registros #13 a #15 em `falsos-positivos.md`.)

1. `situacao`: só pontuar quando a data da situação é anterior à última assinatura ou pagamento (regra da Rosie). Hoje a baixa
   regular depois do fim dos contratos pontua 15.
2. `vigencia_longa`: limite de 60 meses só para contratos da Lei 8.666; para os da 14.133, 10 anos (arts. 106 e 107).
3. Fator novo **emergencial recontratado ou acima de 1 ano** (art. 75, VIII; TCU Ac. 1.156/2020), mais assertivo que o
   `emergencial` atual, que pune uma contratação lícita.
4. `heterogeneo`: mínimo de 20 contratos e corte pela distribuição do RJ (Cardinal), em vez de 8 contratos.
5. `socio_sancionado`: só sócio com poder de administração (art. 160).

**Fatores novos com dado já disponível ou ao alcance:** acréscimo acumulado acima de 25% (aditivos do Diário); desconto nulo
ou excessivo (PNCP); porte e capital incompatíveis com o valor, e CNAE contra objeto (dump da Receita já baixado).

**Fonte a investigar antes de qualquer desenho:** participantes e propostas dos pregões do Estado (SIGA/Compras RJ). É a única
porta para proposta única, licitantes ligados no mesmo certame e cartel, que são os indícios com melhor validação e
jurisprudência. O PNCP não publica esses dados.

## Decisões que cabem ao usuário

**Situação em 08/12/2026:** os itens 1 a 5 e o de doações do item 7 já foram decididos e estão no ar (calibragens 1 a 5 em `regras-fp-3`; decisões 8 e 9, contexto, em `regras-fp-9`/`regras-fp-10`, falsos positivos #26; convergência em `regras-fp-9`; doações D e B em 26/11/2026). Continuam abertos: o item 6 (peso do `prazo_curto`), a fonte de participantes dos pregões (item 7) e os fatores novos da proposta acima (porte e capital incompatíveis com o valor, CNAE contra objeto, desconto nulo ou excessivo). O acréscimo acima de 25% é coberto em parte pelo `pago_acima` (pago acima de 125% do contratado no SIGA). **Medição e desenho das cinco frentes em [frentes-2026-12-08.md](frentes-2026-12-08.md)**, com a fonte de participantes achada no SIGA.

1. Aprovar a integração (catálogo → JSON → "Fundamento" na ficha).
2. Quais das cinco correções de calibragem aplicar.
3. **Materialidade e qualidade de dado fora da soma?** `valor_alto`, `valor_medio`, `cnpj_divergente` e a herança
   `empresa_alto`/`empresa_medio` não são indícios de fraude; hoje somam pontos como se fossem.
   **Decidido pelo usuário em 08/12/2026:** a materialidade sai da soma (`valor_alto` e `valor_medio` passam a peso 0 e ficam como contexto; a empresa ou o contrato que só tem valor sai da fila e o valor desempata a fila de contratos). `cnpj_divergente` e a herança `empresa_alto`/`empresa_medio` continuam na soma por ora.
4. **Fatores sem fundamento:** `sucessao` (sem sanção), `ex_servidor` e `rescindido`: manter, reduzir ou tornar contexto.
5. **Convergência em vez de soma?** Exigir, para "risco alto", fatores de pelo menos duas tipologias diferentes (a lógica do
   TCU no Ac. 1.798/2024), em vez de só pontos.
   **Decidido pelo usuário em 08/12/2026:** o nível "alto" exige 50 pontos ou mais e fatores de pelo menos duas das três perguntas (A, deveria ter sido licitado?; B, quem está por trás?; C, está caro ou cresceu demais?), ou uma violação objetiva (empresa: `sancao_vigente`; contrato: `sancionada_na_assinatura` e `emergencial_irregular`). Sem isso, a faixa alta fica em médio (`regras-fp-9`, `Empresas::nivel`).
6. Peso de `prazo_curto` (15) diante da evidência conflitante.
7. Investigar a fonte de participantes dos pregões e se vale coletar doações eleitorais do TSE (dado pessoal, leitura política).
