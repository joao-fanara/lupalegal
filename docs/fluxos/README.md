# Fluxogramas do Painel de Indícios RJ (`/painel/`)

Tradução da lógica do painel em fluxogramas, para que pessoas e outros sistemas possam auditar **como o painel decide**: quem entra, que regra marca cada fator, quanto ele pesa e o que tira um caso da fila.

Tudo aqui sai do código-fonte, não do site no ar. Cada regra tem um código (`EMP-23`, `CON-15`...) que aponta o arquivo, a função, o trecho literal e a linha no [catálogo `regras.json`](regras.json) (341 regras).

## Mapa dos documentos

| Doc | Assunto | Telas | Regras |
|---|---|---|---|
| [01-acesso](01-acesso.md) | Link pessoal, sessão, POST permitido, rotas | todas | ACE-01..17 |
| [02-score-empresa](02-score-empresa.md) | Universo, exclusões, grupos, pontos e níveis | `/painel`, `/painel/empresas`, `/painel/como-funciona` | EMP-01..03, EMP-29..37 |
| [03-fatores-empresa](03-fatores-empresa.md) | Os 25 fatores por empresa, um a um | `/painel/empresa/...` | EMP-04..28, EMP-42..44 |
| [04-score-contrato](04-score-contrato.md) | Montagem do contrato e os 19 fatores por contrato | `/painel/contratos`, `/painel/contrato` | CON-01..26 |
| [05-revisao](05-revisao.md) | Dúvida, parecer de IA, falso positivo, pacote para IA, exibição do fator | `/painel/consulta-ia` e marcações | REV-01..12 |
| [06-orgaos](06-orgaos.md) | Exposição das pastas, eixos e percentis | `/painel/orgaos`, `/painel/orgao/...` | ORG-01..05 |
| [07-prazos](07-prazos.md) | Vencimentos, inconsistências de vigência, ordem da tabela | `/painel/prazos` | PRZ-01..14 |
| [08-sancionados](08-sancionados.md) | Fornecedores com sanção federal vigente | `/painel/sancionados` | SAN-01..06 |
| [09-pncp](09-pncp.md) | Prazo de publicação no PNCP (indicador do órgão) | `/painel/pncp` | PNC-01..04 |
| [10-fluxos](10-fluxos.md) | Carteiras por unidade, ano contra ano | `/painel/fluxos` | FLX-01..04 |
| [11-tomada-de-contas](11-tomada-de-contas.md) | Classificação das matérias | `/painel/tomada-de-contas` | TDC-01..04 |
| [12-mapa](12-mapa.md) | Cinco camadas por município | `/painel/mapa` | MAP-01..08 |
| [13-dados](13-dados.md) | Ordem do cron que alimenta o painel | — | DAD-01..04 |
| [14-ficha-empresa](14-ficha-empresa.md) | O que a ficha calcula além do score: triagem, órgão citado, linha do tempo, coincidências, doações TSE, capacidade, grafo | `/painel/empresa/...` | FIC-01..26 |
| [15-busca](15-busca.md) | Busca por nome, CNPJ e processo, acervo fora da fila, sanções fora do acervo, sugestões | `/painel/empresas`, `/painel/busca` | BUS-01..11 |
| [16-pastas](16-pastas.md) | Como grafias do Diário viram um órgão, pasta reconhecida, períodos | `/painel/orgaos`, filtros | PAS-01..09 |
| [17-coletores](17-coletores.md) | Regras dos coletores em Python: que CNPJ cada empresa recebe, vínculos, vigência, conferência das fontes, TSE, pessoal | — (alimenta todas) | COL-01..38 |
| [18-medicoes](18-medicoes.md) | Por que cada regra entrou, mudou ou ficou fora: medições com gráficos, data, fonte e como refazer; diário de versões e retratos do score | — | LAN-01..04 |
| [19-beneficios](19-beneficios.md) | Benefícios fiscais de ICMS (SEFAZ-RJ/BEFIS) e incentivos da CODIN/CPPDE: carga, ligação, ficha, grafo, lista de CNPJs da Receita e caminhos de verificação | `/painel/beneficios`, `/painel/caminhos` | BEN-01..12 |
| [20-inexigibilidade-serie](20-inexigibilidade-serie.md) | Alertas de contratação: inexigibilidade em várias unidades em até 180 dias e contrato fora do ramo principal | `/painel/inexigibilidade-em-serie`, ficha | INX-01..08 |
| [21-leitura-de-caso](21-leitura-de-caso.md) | Leitura de casos: achados em quatro partes, famílias, padrão em 24 meses, histórico e relatórios semanal e mensal | `/painel/relatorios`, `/painel/inexigibilidade-em-serie`, ficha | LEI-01..05 |
| [22-boletim-siga](22-boletim-siga.md) | Boletim diário dos contratos SIGA novos: novo, recarga e reaparição; concentração do dia, repetição no mesmo dia e preço acima da mediana; gravação só depois de calcular | `/painel/boletim` | BOL-01..09 |
| [23-emendas](23-emendas.md) | Emendas impositivas da ALERJ a entidades privadas, cruzadas com contratos do SIGA e sanções; leitura pura | `/painel/emendas` | EMD-01..06 |
| [24-cadim](24-cadim.md) | CADIM da ALERJ: sanções de empresas (só pessoa jurídica), alcance pelo tipo, contrato durante a sanção e fatores de sanção no score | `/painel/sancionados`, ficha | CAD-01..15 |
| [25-contratos-alerj](25-contratos-alerj.md) | Contratos em vigor da ALERJ por empresa, cruzados com o SIGA, sanções e vínculos; leitura pura | `/painel/alerj-contratos`, ficha | ACT-01..12 |
| [26-licitacoes-alerj](26-licitacoes-alerj.md) | Editais das licitações da ALERJ (uma página por modalidade, só as 20 primeiras de cada); lista de acompanhamento, sem vencedor nem CNPJ | `/painel/alerj-licitacoes` | ALI-01..13 |

Rotas cobertas (uma por linha da tabela de [01-acesso](01-acesso.md#14-rotas)): `/painel`, `/painel/empresas`, `/painel/empresa/`, `/painel/contratos`, `/painel/contrato`, `/painel/orgaos`, `/painel/orgao/`, `/painel/prazos`, `/painel/sancionados`, `/painel/pncp`, `/painel/fluxos`, `/painel/tomada-de-contas`, `/painel/inexigibilidade-em-serie`, `/painel/relatorios`, `/painel/mapa`, `/painel/consulta-ia`, `/painel/como-funciona`, `/painel/manual`, `/painel/auditoria`, `/painel/auditoria/`, `/painel/tema`, `/painel/busca`, `/painel/beneficios`, `/painel/caminhos`.

## Versão interativa (archify)

[`archify/painel-visao-geral.html`](archify/painel-visao-geral.html) mostra as partes do sistema que alimentam o painel: fontes, coleta, banco, cache, funções, acesso por link e área interna. Clicar em "Funções do painel" abre [`archify/painel-funcoes.html`](archify/painel-funcoes.html), com as funções de dados de cada tela, a rota e as ligações entre elas, inclusive a dúvida pelo link e a decisão na área interna. Ficam de fora as telas que só explicam (`/painel/como-funciona`, `/painel/manual`, `/painel/auditoria`) e as rotas utilitárias (`/painel/entrar`, `/painel/busca`, `/painel/tema`), que estão no documento 01.

Cada caixa cita no máximo três trechos de código, sempre uma definição (função, constante, tabela) ou um trecho com início e fim, escolhidos em [`archify/ancoras.json`](archify/ancoras.json). As linhas não são escritas à mão: `python tools/archify_painel.py` calcula-as do código, exige que o código citado seja igual ao do commit fixado nos links, gera as duas páginas em pt-BR com o archify na versão fixada no script (3.3.5, de github.com/tt-a1i/archify) e grava [`archify/autenticacao.json`](archify/autenticacao.json) com gerador, versão, commit, data e SHA-256 de cada arquivo. A geração é determinística: refazer no mesmo commit dá o mesmo SHA-256. `python tools/archify_painel.py --verificar` (e `tests/test_archify.py`) confere tudo sem Node. Os textos da interface vêm de [`archify/pt-BR.json`](archify/pt-BR.json), feito a partir de `examples/locales/pt.json` do archify (Apache-2.0) e completado neste projeto.

As páginas são material de triagem, não prova: os cartões repetem as ressalvas (pesos escolhidos pelo projeto, valor contratado só como contexto, sem pontos; nível alto só com dois tipos de sinal, PDF do Diário sem valor legal, limite da pseudonimização do pacote para IA). A ficha de quem responde pela peça, e do que ainda não existe, está em [`autenticacao.json`](autenticacao.json) e na tela Auditoria, em "Autenticação da peça".

## No painel

Estes documentos aparecem para quem tem o link do painel em **Ajuda → Auditoria** (`/painel/auditoria`), com os fluxogramas já desenhados, o catálogo com filtro por tema e palavra, a cobertura das telas e os arquivos para outros sistemas. A tela é gerada por `python tools/auditoria_painel.py` (`--desenhar` quando um fluxograma muda; precisa do mermaid-cli) e o teste `tests/test_auditoria_painel.py` falha se ela ficar atrás destes arquivos.

## Como ler um fluxograma

- Retângulo: passo ou resultado. Losango: decisão (pergunta com "sim/não" ou faixas).
- `[EMP-23]` no rótulo: a regra do catálogo que implementa aquele passo.
- `fator +N`: o fator marcado e o seu peso no score.
- Os diagramas descrevem o código; quando o código tem comentário de decisão (data, lei, conferência), o fluxograma repete só o essencial.

## Como auditar (pessoas e sistemas)

1. **Fluxogramas** em [Mermaid](https://mermaid.js.org/), texto puro dentro dos `.md`: o GitHub os desenha, e qualquer ferramenta lê o texto, compara versões e valida a sintaxe.
2. **Catálogo** [`regras.json`](regras.json): lista de objetos com `id`, `area`, `titulo`, `arquivo`, `simbolo` (função onde a regra mora), `ancora` (trecho literal do código), `linha`, `regra` (condição) e `efeito`. É a entrada recomendada para auditoria automática.
3. **Conferência contra o código**: `python tools/conferir_fluxos.py` procura cada `ancora` a partir da função `simbolo`. Se um trecho sumiu, a regra mudou no código e o fluxograma precisa ser revisto; se só a linha andou, `--atualizar` regrava os números.
4. **Teste** `tests/test_fluxos.py` (roda no CI com os demais; 8 testes): falha se um trecho do catálogo sumir, se uma linha estiver desatualizada, se uma rota do painel não aparecer aqui, se um fator ou peso de `PESOS` / `PESOS_CONTRATO` divergir das tabelas de 03 e 04, ou se um código de regra citado nos diagramas não existir no catálogo (e vice-versa).

5. **Cobertura das telas** [`cobertura.json`](cobertura.json): toda chamada `Classe::metodo` e toda função definida nas views do painel (100 chamadas e 113 funções em 15/12/2026) aparece uma vez, apontando as regras do catálogo que a cobrem ou dizendo por que só desenha a tela. O teste falha se surgir chamada ou função sem classificação, se uma regra citada não existir no catálogo ou se uma entrada ficar órfã.

Regra de manutenção: mudou fator, peso, limiar ou fluxo do painel, atualize o fluxograma e o catálogo **no mesmo commit**, como já se faz com o manual (`docs/manual-painel.md`).

## Decisão de ferramenta (06/12/2026)

Pesquisa feita para esta tarefa (exigência do `AGENTS.md`). A busca no GitHub pela API não estava disponível na sessão; as opções abaixo vêm do conhecimento prévio do agente, e só o archify foi baixado e lido.

| Opção | O que faz | Por que sim / não aqui |
|---|---|---|
| **Mermaid** (`mermaid-js/mermaid`, MIT) | Diagramas em texto | **Escolhido** como formato de auditoria: texto versionado, legível por máquina, desenhado pelo GitHub. |
| **archify** (`tt-a1i/archify`, Apache-2.0; lido em 06/12/2026, versão 3.3.5) | Skill de agente que gera HTML interativo a partir de JSON validado, com trechos de código fixados num commit; lê Mermaid | Bom para **apresentação** (uma página interativa por tela). Não analisa PHP; cada caixa cita no máximo 3 trechos e o fluxo tem até 6 colunas, apertado para o score. Fica como camada opcional sobre estes fluxogramas. |
| DMN (`bpmn-io/dmn-js`) | Tabelas de decisão padrão OMG | Alternativa para os fatores, mas exige editor próprio e XML; adiado. |
| code2flow, dephpend, Deptrac | Grafo de chamadas e dependências de PHP | Mostram estrutura, não regra de negócio; não atendem o foco (regras). |
| tbls | Diagrama ER a partir do banco | Útil para as tabelas que alimentam o score; adiado. |

Decisão: fluxogramas Mermaid escritos a partir do código, com catálogo de regras ancorado no código e conferido por teste. O foco são as regras de negócio, não a estrutura de classes.
