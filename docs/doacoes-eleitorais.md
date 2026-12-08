# Doações eleitorais (TSE) × contratadas do Estado. Desenho para aprovação, 26/11/2026

Pedido: cruzar as doações de campanha publicadas pelo TSE com as empresas contratadas pelo Estado do RJ e os seus sócios, e
mostrar o resultado como indício no painel restrito. **Implementado em 26/11/2026 só para os indícios D e B (ver "Decisão do usuário" e "Implementação" no fim).** Este documento registra o que foi conferido,
a pesquisa e o desenho, e espera a decisão do usuário. É o item 8 de [indicios/lacunas.md](indicios/lacunas.md) ("Doação eleitoral
de sócio a quem contrata", custo médio, decisão do usuário). O catálogo `indicios/catalogo.yml` ainda não tem tipologia de doação.

## 1. O que o TSE publica. Conferido em 26/11/2026 no site real

**Catálogo:** `dadosabertos.tse.jus.br` (CKAN). `api/3/action/package_search?q=prestacao contas` devolve 26 conjuntos:
`prestacao-de-contas-eleitorais-AAAA` para 2002 a 2026, ano a ano (o de 2022 se chama
`dadosabertos-tse-jus-br-dataset-prestacao-de-contas-eleitorais-2022`), e `prestacao-de-contas-partidarias-AAAA` para 2014 a 2026.

**Arquivos** (todos em `https://cdn.tse.jus.br/estatistica/sead/odsele/prestacao_contas/`; tamanho pelo `Content-Length`, todos 200):

| Eleição | Arquivo | Tamanho | Observação |
|---|---|---|---|
| 2026 (geral) | `prestacao_de_contas_eleitorais_candidatos_2026.zip` | 369 MB | `Last-Modified` 26/11/2026: ainda é atualizado |
| 2024 (municipal) | `prestacao_de_contas_eleitorais_candidatos_2024.zip` | 1,33 GB | |
| 2022 (geral) | `prestacao_de_contas_eleitorais_candidatos_2022.zip` | 500 MB | |
| 2020 (municipal) | `prestacao_de_contas_eleitorais_candidatos_2020.zip` | 1,40 GB | |
| 2018 (geral) | `prestacao_de_contas_eleitorais_candidatos_2018.zip` | 327 MB | |
| 2016 (municipal) | `prestacao_de_contas_eleitorais_candidatos_2016.zip` | **404** | outro nome; não investigado (fora do recorte) |
| 2014 (geral) | `prestacao_final_2014.zip` | 202 MB | leiaute antigo (`.txt`); há também `prestacao_contas_final_sup_2014.zip` |
| 2010 (geral) | `prestacao_contas_2010.zip` | 110 MB | leiaute mais antigo: `candidato/RJ/ReceitasCandidatos.txt`, 19 colunas |

Também existem, por eleição, os de órgãos partidários (`prestacao_de_contas_eleitorais_orgaos_partidarios_2022.zip`, 19 MB), CNPJ de
campanha, extratos bancários e, a partir de 2026, documentos fiscais. Os candidatos e o resultado (`DS_SIT_TOT_TURNO`: eleito ou não)
estão em `cdn.tse.jus.br/estatistica/sead/odsele/consulta_cand/consulta_cand_AAAA.zip` (2022: 5,0 MB; 2026: 3,7 MB; 51 colunas).

**Não é preciso baixar o zip inteiro.** O CDN aceita `Range`. Lendo só o diretório central e o membro do RJ, a carga de uma eleição
cai de centenas de MB para 1 a 3 MB (provado com `zipremoto.py`, nas notas da sessão). Membros do RJ, comprimidos:
`receitas_candidatos_2022_RJ.csv` 1,3 MB (14,6 MB aberto), `receitas_candidatos_doador_originario_2022_RJ.csv` 0,4 MB,
`receitas_candidatos_2018_RJ.csv` 2,1 MB, `receitas_candidatos_2026_RJ.csv` 1,5 MB, `receitas_candidatos_2014_RJ.txt` 2,9 MB.
Há também `_BR` (presidente) e `_BRASIL` (tudo).

**Colunas (2018, 2022 e 2026: 60; separador `;`, Latin-1, entre aspas).** As que importam: `AA_ELEICAO`, `SG_UF`, `DS_CARGO`,
`SQ_CANDIDATO`, `NM_CANDIDATO`, `NR_CPF_CANDIDATO`, `SG_PARTIDO`, `DS_ORIGEM_RECEITA` ("Recursos de pessoas físicas", "de partido
político", "de outros candidatos", "próprios", "Financiamento Coletivo"...), `NR_CPF_CNPJ_DOADOR`, `NM_DOADOR`, `NM_DOADOR_RFB`,
`DT_RECEITA`, `VR_RECEITA`, `DS_RECEITA`. O arquivo `doador_originario` (23 colunas) traz `NR_CPF_CNPJ_DOADOR_ORIGINARIO`,
`NM_DOADOR_ORIGINARIO_RFB`, `TP_DOADOR_ORIGINARIO` e `CD_CNAE_DOADOR_ORIGINARIO`: quem deu o dinheiro ao partido que o repassou.
**2014 (32 colunas):** `CPF/CNPJ do doador`, `Nome do doador (Receita Federal)`, `Data da receita`, `Valor receita` e as colunas do
**doador originário** na mesma linha. **2010:** 19 colunas, sem doador originário.

**CPF do doador: vem COMPLETO, 11 dígitos, em todos os anos conferidos** (2010, 2014, 2018, 2022, 2026). Nas linhas do RJ, a coluna
tem só três formas: 11 dígitos (pessoa física), 14 (pessoa jurídica: partidos, comitês e, até 2014, empresas) e `-9` ou `#NULO`.
O **CPF do candidato** vem completo até 2022 e **vem `-9` em 2026**: o TSE passou a omiti-lo.

## 2. Pesquisa (regra do AGENTS.md)

| Projeto | Licença | Estado | O que faz | Aproveitamento |
|---|---|---|---|---|
| [turicas/eleicoes-brasil](https://github.com/turicas/eleicoes-brasil) (Brasil.IO) | GPL-3.0 | ativo (commit em 11/2026) | baixa e normaliza todo o TSE, inclusive `receita.csv`; preenche CPF ausente só com título e nome exatos e um único CPF | **ideia, não código** (GPL é incompatível com copiar para cá): nome sem aproximação e recusa do ambíguo, a mesma linha de `docs/falsos-positivos.md` |
| [silvadenisson/electionsBR](https://github.com/silvadenisson/electionsBR) | sem licença no GitHub (CRAN: GPL) | ativo | pacote R que baixa candidatos e votação | nada: R, e não trata prestação de contas |
| [okfn-brasil/serenata-de-amor](https://github.com/okfn-brasil/serenata-de-amor) | MIT | parado desde 01/2024 | Rosie: suspeitas na cota parlamentar | já usado (regra da situação cadastral); não cruza doações |

Nenhum projeto mantido faz o cruzamento doação × contratada × sócio de CPF mascarado. O que existe é o "Às Claras" (Transparência
Brasil, fora do ar, não conferido) e a literatura: Boas, Hidalgo e Richardson, "The Spoils of Victory" (J. of Politics, 2014),
mediu que doadores de candidatos eleitos recebem mais contratos (**citado de memória, a conferir antes de ir para o catálogo**), e
Velasco et al. e Michiles Jr., já no catálogo como atributo. **Decisão:** ferramenta própria, biblioteca padrão do Python
(`urllib`, `zipfile` por `Range`, `csv`), no mesmo molde de `receita_socios.py` e `doerj_linha_tempo.py`.

## 3. Medido antes de desenhar (só contagens; nenhum nome nem CPF saiu da memória)

Casamento: CPF completo do TSE → os 6 dígitos centrais (`cpf[3:9]`, que é o que a Receita deixa à mostra em `***123456**`) + nome
normalizado (minúsculas, sem acento nem pontuação). Sócios: a união das 16 edições locais da Receita (21.855 pessoas físicas,
7.201 raízes contratadas). Candidatos do RJ (governador, senador, deputado federal e estadual).

| Eleição | Receitas | Doadores PF | Nomes com 2+ CPFs | Colisão nome + 6 dígitos | **PF casados com sócio** | Raízes | Mesmo nome, 6 dígitos diferentes (descartados) | Contratadas que doaram como PJ |
|---|---|---|---|---|---|---|---|---|
| 2014 | 46.176 | 11.541 | 29 | 0 | 60 | 70 | 39 | **37** (direto ao candidato) |
| 2018 | 34.216 | 9.306 | 16 | **1** | 110 | 107 | 22 | 2 (depois da ADI 4650; não conferidas) |
| 2022 | 20.719 | 7.613 | 2 | 0 | 122 | 102 | 18 | 1 |
| 2026 | 27.750 | 6.955 | 3 | 0 | 90 | 86 | 18 | 0 |

**Taxa de homônimos:** só pelo nome, 0,03% a 0,25% dos nomes de doador têm 2 ou mais CPFs; com os 6 dígitos, 1 colisão em
35.415 doadores (2018). Os "mesmo nome, dígitos diferentes" (18 a 39 por eleição) são exatamente os homônimos que o casamento só por
nome acusaria: **o casamento exige nome e 6 dígitos**. O risco que sobra é o de 1 em ~35 mil, e ele é detectável: quando um
par (nome, 6 dígitos) do TSE tem 2 CPFs completos, o par inteiro é descartado como ambíguo.

Em 2014 a maior parte do dinheiro de empresa não ia direto ao candidato, ia ao partido ou ao comitê e era repassada. O arquivo de
2014 traz o doador originário em 617 linhas de PJ e 112 de PF só nas primeiras linhas lidas: **2014 precisa do doador originário**,
ou o cruzamento direto perde as doações maiores.

## 4. Desenho

### Recorte

- **Entram:** as eleições gerais de **2014** (PJ: CNPJ da contratada, direto e originário), **2018, 2022 e 2026** (PF: sócios),
  candidatos do RJ a governador, vice, senador, deputado federal e estadual (todos no arquivo `_RJ`), e o resultado de cada
  candidatura (`consulta_cand`). 2026 ainda muda (`Last-Modified` de hoje): recarregar quando o TSE fechar a prestação final.
- **Opcional, decisão do usuário:** **2010** (PJ, leiaute antigo, sem doador originário; só vale se os contratos do portal cobrem
  2011 a 2014) e as **prestações dos diretórios estaduais** dos partidos (doação de sócio ao partido, não ao candidato).
- **Ficam fora:** eleições municipais (2016, 2020, 2024). Prefeito e vereador não contratam pelo Estado; o cruzamento com
  contratos estaduais não tem fundamento. Presidente (`_BR`) também fica fora.

### Regras de casamento

1. **PJ (até 2014):** raiz do CNPJ do doador (ou do doador originário) = raiz contratada. Sem homônimo.
2. **PF (sócio):** nome normalizado **e** 6 dígitos centrais iguais aos de um sócio pessoa física da raiz, em qualquer edição
   local da Receita. Par (nome, 6 dígitos) com 2 CPFs completos diferentes no TSE: descartado.
3. **Era sócio na data da doação?** Com a data de entrada da Receita e as saídas da linha do tempo: `sim` (entrou antes da
   doação e não saiu antes), `depois` (entrou depois) ou `incerto` (sem data de entrada). **Só `sim` vira indício**; `depois` só
   aparece como informação.
4. Ente público (natureza 1xxx) e consórcio não recebem indício (mesma proteção do score).
5. Doação do sócio **ao próprio** candidato (sócio que é o candidato: recursos próprios) não é doação a terceiro: vai para o indício D.

### Indícios propostos (todos fora do score; só painel e `/interno`)

**A. Doação a eleito, seguida de contrato no mandato.** A contratada (2014) ou um sócio dela que já era sócio doou a um candidato
**eleito**; a contratada assina contrato no mandato seguinte (posse em 1º/jan do ano seguinte, 4 anos). Ligação ao órgão:
governador e vice, todo o Executivo; deputado ou senador, só se virou **titular de uma pasta** no mandato (`pasta_titular`, pelo
nome; a conferir na implementação se o casamento por nome é confiável) e o contrato é com essa pasta no período em que ele a
chefiou. Para não acusar toda empresa grande que contrata sempre: conta o **primeiro** contrato com o órgão depois da doação, ou
contrato por **contratação direta** (dispensa, inexigibilidade, emergencial), onde há escolha.
*Fundamento (artigos citados de memória, a conferir no texto da lei antes de ir para o catálogo):* Lei 9.504/1997, art. 24 (vedações a doador) e art. 81 (doação de PJ, revogado pela Lei 13.165/2015 depois da ADI
4650); Lei 14.133, art. 14, IV (impedimentos por vínculo); a literatura acima. *Falsos positivos:* empresa que já contratava antes
da doação (filtrada pelo "primeiro contrato"); doação pequena de sócio por convicção política (mostrar o valor e a ordem de
grandeza); o casamento por nome do titular com o deputado; sócio que doou a vários candidatos, inclusive perdedores (mostrar todos).

**B. Doação em bloco de sócios.** Dois ou mais sócios da mesma contratada doam ao mesmo candidato na mesma eleição. É a forma
conhecida de contornar a proibição da doação de empresa (a empresa "doa" pelos sócios). *Fundamento:* ADI 4650 (STF, 2015) e Lei
13.165/2015; a soma por empresa é o que interessa ao fiscal. *Falsos positivos:* empresa familiar com família politicamente
engajada (mesmo sobrenome); candidato que é parente dos sócios. Mostrar o parentesco aparente (mesmo sobrenome) como aviso.

**C. Concentração.** Medida do lado do candidato eleito: parcela das doações de PF que vem de sócios de contratadas do Estado, e de
quais órgãos. Indicador do candidato e do órgão (para o mapa), **não da empresa**: não entra na ficha como indício contra ela.

**D. Candidato ou eleito sócio de contratada.** CPF completo do candidato (até 2022) → 6 dígitos + nome contra os sócios. A
Constituição (art. 54, I, "a" e II, "a", e a Constituição do RJ para deputado estadual, **artigo a conferir**) proíbe o
parlamentar de ser dono, controlador ou diretor de empresa com contrato com pessoa jurídica de direito público. É o indício mais
objetivo dos quatro. *Limite:* 2026 vem sem CPF do candidato; só por nome é fraco demais, então 2026 fica de fora de D.
*Falsos positivos:* contrato com cláusulas uniformes (exceção da própria Constituição); sócio sem poder de administração.

**Não proposto: "doação acima da capacidade aparente".** O limite legal é 10% dos rendimentos brutos do ano anterior (Lei 9.504,
art. 23, §1º), e o portal não tem a renda de ninguém. Comparar com o capital social da empresa mede outra coisa, e o TSE já manda
à Receita a lista de quem passou do limite. O valor da doação aparece; o indício, não.

### Dado pessoal (LGPD)

- O CPF completo do TSE só existe na memória da ferramenta local, para tirar os 6 dígitos e testar a colisão. **Nunca é gravado**,
  nem no CSV intermediário. Doador que não casou com sócio não sai da memória.
- Grava-se: nome do doador como a Receita publica, CPF mascarado no formato da Receita (`***123456**`), nome, cargo, partido e
  resultado do candidato (pessoa pública no exercício de candidatura), data, valor, origem (direta ou originária) e ano.
- Gravação pela entrada padrão do ssh, como `doerj_linha_tempo.py -`; a ferramenta do servidor recusa arquivo.
- **Painel autenticado e `/interno`:** nomes, valores, candidato. **Ficha pública:** no máximo "doação eleitoral de sócio
  detectada (AAAA)", sem nome, sem valor e sem candidato. Para 2014 PJ (a própria empresa doou, dado de pessoa jurídica), a ficha
  pública também diz só "doação eleitoral da empresa detectada (2014)", até o usuário decidir mostrar mais.
- Os números de candidatos e os nomes de eleitos não são dado sensível, mas a combinação "fulano doou a beltrano" é leitura
  política: por isso tudo restrito.

### Implementação (depois da aprovação)

- **Migração 051** `empresa_doacao` (raiz, ano, tipo `pj`/`socio`/`candidato`, origem `direta`/`originaria`, doador_nome e
  cpf_mascarado **DADO PESSOAL**, era_socio `sim`/`depois`/`incerto`, candidato_nome, candidato_cargo, partido, eleito, data, valor).
- **Local:** `tools/tse_doacoes.py ANOS CNPJS.tsv PASTA_RECEITA` lê por `Range` só os membros do RJ, casa e escreve o CSV na
  saída padrão. **Servidor:** `tools/doerj_doacoes.py -` grava (substitui tudo, numa transação, recusa arquivo).
- **PHP:** `Empresas::doacoes(raiz, restrito)` e uma seção "Doações eleitorais" na ficha do painel (edição pontual em
  `app/Views/painel/empresa.php`); linha "doação eleitoral … detectada" na ficha pública.
- **Provas:** unittest (casamento por nome e 6 dígitos, recusa do ambíguo, CPF completo ausente do CSV, era_socio, 2014 originário,
  leiaute de 2014) e `provar_painel_http.php` (seção no painel; ficha pública sem nome nem valor).
- **Antes de dar por pronto:** conferência do topo em produção e registro em `docs/falsos-positivos.md`; tipologia no catálogo
  `docs/indicios/catalogo.yml` (coordenar com a sessão do banco de indícios).

## 5. Decisões do usuário

1. Aprova o recorte (2014, 2018, 2022 e 2026; estaduais e federais do RJ; sem municipais)? Inclui 2010 e os diretórios
   estaduais dos partidos?
2. Quais indícios implementar: A, B, C, D? (Recomendação: **D e B primeiro**, que são os mais objetivos; A depois, com o casamento
   de titular de pasta conferido; C só como número do candidato.)
3. A ficha pública mostra "doação eleitoral detectada" ou nada?
4. Confirma que fica tudo fora do score até a conferência do topo em produção?

## Decisão do usuário (26/11/2026): D e B aprovados; A e C não; ficha pública só frase sem nome; fora do score

- **Entram** os indícios **D** (candidato eleito sócio de contratada) e **B** (doação em bloco de sócios).
- **Não entram** o C (concentração por candidato). O A (doação a eleito seguida de contrato) ficou de fora nesta rodada e entrou depois, a pedido do usuário em 26/11/2026 (seção "Indício A" abaixo).
- **Ficha pública:** só frases ("Doação eleitoral de sócio detectada (2022)", "Doação eleitoral da empresa detectada (2014)", "Sócio que foi candidato a cargo eletivo detectado (2018)"), sem nome, CPF, candidato, partido nem valor. Nome, CPF mascarado, candidato, partido, valor e os indícios só no painel autenticado e em `/interno`.
- **Fora do score:** não há peso, fator nem nível; o indício é para verificação, não prova.

## Implementação

| Arquivo | O que faz |
|---|---|
| `backend/db/051-empresa-doacao.sql` | tabela `empresa_doacao` (raiz, ano, tipo socio/pj/candidato, origem, doador, CPF mascarado, era_socio, candidato, cargo, partido, eleito, situação, data, valor); também em `instalar.sql` |
| `tools/tse_doacoes.py` | ferramenta local: lê o TSE por HTTP Range (sem baixar o zip nem gravar em disco), casa com os sócios da Receita e escreve o CSV na saída padrão; resumo agregado no stderr |
| `tools/doerj_doacoes.py` | carregador: só aceita `-` (entrada padrão), valida tudo, recusa 11 dígitos seguidos em qualquer campo e substitui a tabela numa transação |
| `app/Empresas.php` | `Empresas::doacoes($raiz, $restrito, $natureza, $contratos, $nome)` e `dataInicioContrato()` (a mesma data de contrato de `linhaDoTempo`) |
| `app/Views/_doacoes.php` | lista e indícios da área restrita; usada em `painel/empresa.php` e `interno/relatorio.php`; `empresa.php` (pública) mostra só as frases |

**Como rodar** (nesta máquina; o CSV tem dado pessoal e nunca vai para o Git nem para arquivo no servidor):

    python tools/tse_doacoes.py 2014,2018,2022,2026 outputs/cnpjs.tsv C:/projetos/dados-receita-cnpj       | ssh hostgator-fanara 'umask 077; cd ~/doerj/tools && eval "$(~/doerj-var/venv/bin/python doerj_ambiente.py)" && ~/doerj-var/venv/bin/python doerj_doacoes.py -'

O comando ssh é o de `tools/linha_tempo_mensal.sh`. Se a ferramenta falhar (fonte quebrada, 200 que não é zip, CRC errado, poucas linhas), sai com código 1 e escreve nada: o banco fica com os dados anteriores. Aplicar antes a migração 051 no servidor.

**Regras como implementadas**

- Casamento PF: nome normalizado e `cpf[3:9]` iguais aos de um sócio PF da raiz (união de todas as edições locais da Receita); par (nome, 6 dígitos) com 2 ou mais CPFs completos no TSE é descartado. 2014: o doador originário PF também vira `socio` (origem `originaria`); PJ (até 2014) pela raiz do doador direto ou originário.
- `tipo candidato`: CPF completo do candidato (consulta_cand 2014, 2018, 2022) contra os sócios; uma linha por candidato, ano e raiz; 2026 não gera (CPF vem `-9`). `eleito` se qualquer turno começa por ELEITO; as doações também recebem `eleito` e a situação, por `SQ_CANDIDATO` (2026 fica sem).
- **D:** candidato eleito a deputado estadual, deputado federal ou senador (art. 54), `era_socio = sim`, e a empresa tem contrato com início no mandato (1º/fev do ano seguinte até 31/jan de ano+5; senador, ano+9). Governador, vice e suplente aparecem na lista, sem indício. Ente público (1xxx) e consórcio: sem indício.
- **B:** 2 ou mais sócios (pessoas distintas) com `era_socio = sim` doando ao mesmo candidato na mesma eleição; aviso de falso positivo quando dois doadores, ou um deles e o candidato, têm o mesmo último sobrenome.
- Mesmo sem contrato, o parlamentar sócio aparece na lista; só o indício D exige o contrato no mandato.

**Provas:** `tests/test_tse_doacoes.py` (casamento, ambiguidade, 2014, candidato, CSV sem 11 dígitos, zip remoto com ZIP64, carregador), `tests/provar_contratacoes.php` (D e B, mandato, suplente, ente público, consórcio, público sem dado pessoal, fora do score) e as três provas HTTP (`provar_painel_http.php`, `provar_contratacoes_http.php`, `provar_interno_http.php`).

## No ar em 26/11/2026 (commits `0828509` e `bb314d9`)

- **Publicação:** produção conferida igual ao commit anterior nos 4 arquivos do app antes do envio; cópia
  `~/doerj-antes-doacoes-20261126-2023.tgz`; enviados 7 arquivos por `git -c core.autocrlf=false archive`, md5 iguais ao commit,
  `php -l` limpo; aplicada só a migração 051. `instalar.sql` não foi enviado (o do servidor já difere do Git; não é usado em produção).
- **Carga:** 1.147 linhas em 337 raízes, pela entrada padrão do ssh (`umask 077`); CSV local apagado em seguida; nenhum arquivo no
  servidor. Por eleição: 2014 com 252 doações da própria empresa, 187 de sócios (117 já sócios) e 16 candidatos; 2018 com 234 de
  sócios (106 já sócios) e 23 candidatos; 2022 com 232 (177) e 21; 2026 com 182 (todas `sim`, eleição deste ano). Pares ambíguos: 0.
- **Indícios em produção (mesmo caminho do painel, 337 raízes):** **D em 2 raízes** (uma gravadora com sócio-administrador eleito
  senador em 2018 e deputado federal em 2014; uma rádio com sócio eleito deputado estadual em 2022; ambas com contrato iniciado no
  mandato. Rádio é concessão, caso expresso do art. 54, I, "a"). **B: 28 grupos em 18 raízes**, 13 deles com o aviso de mesmo
  sobrenome. Conferência dos dois D: nenhum erro de regra; casos plausíveis para verificação.
- **Conferido no ar:** ficha pública de duas raízes com as frases e sem CPF mascarado nem valor; painel (link de 1 hora criado e
  revogado no servidor, token sem sair de lá, 403 depois) com a seção, D numa raiz e B na outra, sem inline e sem erro de PHP.
- **Não está no cron:** recarregar à mão quando o TSE fechar a prestação de 2026 (o arquivo ainda muda) e a cada edição nova da Receita.

## Indício A (pedido do usuário em 26/11/2026)

Implementado em `Empresas::doacoes` (restrito) por `Empresas::indicioA`; fora do score; modo público inalterado (nenhuma frase nova).
Regra como implementada:

1. Contam as doações de linhas `eleito = 1` com `tipo = 'pj'` ou (`tipo = 'socio'` e `era_socio = 'sim'`), agrupadas por (ano, candidato,
   cargo). Data do grupo = menor `data` não nula, senão 1º/out do ano; guarda doadores distintos e o total.
2. Ente público (1xxx) e consórcio: sem indício, como no D.
3. Governador e vice: mandato de 1º/jan do ano seguinte a 31/dez do quarto ano, contrato com qualquer órgão. Parlamentar (as chaves de
   `CARGOS_ART54`): mandato de 1º/fev a 31/jan (4 anos; senador 8) e só se o eleito foi titular de pasta (`pasta_titular`, nome completo
   normalizado igual; período MIN..MAX(`data_pub`) por titular e pasta); o contrato conta se é com essa pasta (`mesmoOrgao`) e começa na
   interseção do mandato com o período. Outros cargos (suplente etc.): nada. Tabela ausente: nenhum A parlamentar.
4. Início do contrato por `dataInicioContrato`; sem data, ignora.
5. Para não acusar quem sempre contratou, o contrato na janela só conta se (a) é o primeiro da empresa com aquela entidade depois da doação,
   ou (b) é contratação direta no SIGA (mesma raiz e mesmo processo; `emergencial = 'S'` ou dispensa/inexigibilidade). Uma consulta ao SIGA.
6. Um indício por (ano, candidato), com o total, o número de doadores, e quantos contratos são "primeiro com o órgão" e quantos "por
   contratação direta". Texto termina em "Indício a verificar: doação não prova favorecimento."

**Medição prévia em produção:** governador: 4 pares raiz/ano com doação a governador eleito, 1 com contrato no mandato que é o primeiro
com o órgão. Parlamentares: 81 eleitos receberam doação, 23 casam com titular de pasta pelo nome completo, 41 pares raiz/candidato, 2 com
contrato com a pasta chefiada no período, ambos o primeiro com o órgão e 1 também por contratação direta.

**Falsos positivos conhecidos:** homônimo do titular da pasta (nome completo igual de outra pessoa); período unido com lacunas (quem saiu e
voltou à pasta fica como se tivesse ficado o tempo todo; separar por mês sem capa se der problema); doação pequena por convicção
(o valor aparece no texto, a gravidade é de quem lê).

### Indício A no ar (26/11/2026, commits `a7a4be2`, `6be0b72` e `be1b84b`)

- Só `app/Empresas.php` foi enviado (sem migração). A produção estava igual ao commit anterior (md5); cópia `~/doerj-antes-indicio-a-20261126-2150.tgz`; md5 igual ao commit e `php -l` limpo.
- Correções na revisão: o contrato que casa com duas pastas do mesmo titular não conta duas vezes; plural em "N primeiros com o órgão".
- Conferido no servidor com `Empresas::doacoes` sobre todas as raízes com doação, pelo mesmo caminho do painel: **A em 3 raízes**, igual à medição prévia. São 1 doação de sócio ao governador eleito em 2018, com o primeiro contrato da empresa com o órgão no mandato, e 2 doações de sócio a deputados estaduais eleitos em 2022 que chefiaram a pasta contratante: Desenvolvimento Regional do Interior, com 3 contratos, e Turismo, com 1 contrato que também é contratação direta. B (28) e D (2) não mudaram, e a ficha pública continua sem valor nem candidato.

O painel mostra os candidatos dos indícios A, B e D no grafo de relações da ficha (um nó por candidato, arestas de doação tracejadas, sem CPF; ver STEPS.md, "Grafo de relações na ficha do painel").

### Candidatos no grafo e regras no "Como funciona" no ar (26/11/2026, commits `d8ebf7c`, `f81f93e` e `111bab8`)

- Enviados `app/Empresas.php`, `app/Views/painel/_grafo.php`, `app/Views/painel/empresa.php`, `app/Views/painel/como-funciona.php` e `public/assets/css/painel.css`. A produção estava em `dcb520b`, publicado por outra sessão e já contido neste HEAD. Cópia `~/doerj-antes-grafo-doacoes-20261126-2228.tgz`; md5 igual ao commit; `php -l` limpo.
- Conferido no ar com um link de 1 hora criado e revogado no servidor (403 depois da revogação):
  - as 5 fichas de casos (3 de A, 1 de D, 1 de B) respondem 200, com o nó `g-candidato` e as arestas de doação;
  - "chefiou a pasta" aparece nas 2 fichas de A de deputado;
  - nos dois SVG não há CPF mascarado nem `style=`, e não há erro de PHP;
  - a seção `#cf-doa` aparece no "Como funciona".
- Na conferência, uma cópia de uma ficha (com dado pessoal) ficou por instantes em `~` no servidor. Foi apagada com `shred` logo em seguida. A próxima conferência deve contar direto no servidor, sem salvar a página em arquivo.
- Pendência visual: na versão ampliada, em grafos densos, os rótulos das arestas de doação podem encostar em outros rótulos, como já acontecia com os rótulos de vínculo.

### Grafo ampliado arrastável no ar (26/11/2026, commit `6b77b59`)

- Enviados `_grafo.php`, `painel/empresa.php`, `painel.css` e o novo `public/assets/js/grafo.js`. A produção estava igual ao commit anterior nos três arquivos que já existiam. Cópia `~/doerj-antes-grafo-arrasto-20261126-2252.tgz`; md5 igual ao commit; `php -l` limpo; `grafo.js` responde 200 como `text/javascript`.
- Conferido no ar com link de 1 hora criado e revogado no servidor (403 depois), em duas fichas:
  - só o SVG ampliado tem `data-arrastavel`;
  - `data-no` únicos, e toda aresta aponta para um nó existente;
  - sem `style=` e sem script inline;
  - "Reorganizar" vem com `hidden`, e o JS o mostra.
- A página foi lida por pipe, sem gravar em arquivo.
- O arrasto em si (mouse, linha e rótulo acompanhando, Reorganizar, clique em vinculada que ainda navega) foi testado localmente pelo programador. O toque com o dedo não foi testado.
