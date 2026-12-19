# 19 · Benefícios fiscais e incentivos (SEFAZ-RJ e CODIN)

Código: `app/BeneficiosFiscais.php`, `app/CaminhosBeneficios.php`, `app/Views/painel/beneficios.php`, `app/Views/painel/_beneficios.php`, `app/Views/painel/caminhos.php`, `app/Views/painel/_caminhos.php`, `backend/db/065-caminhos-feedback.sql`, `public/assets/js/caminhos.js`, `tools/sefaz_beneficios.py`, `tools/codin_cppde.py` e `tools/doerj_beneficios.py`. A base é de leitura: não altera score, pesos, fatores, limiares ou regras de casamento.
Cada `[BEN-nn]` está no [catálogo](regras.json).

## 19.1 A base consultável (`/painel/beneficios`)

```mermaid
flowchart TD
    A(["GET /painel/beneficios?base=sefaz|cppde&q=...&pagina=..."]) --> S{"Sessão válida do painel? [ACE-03]"}
    S -- não --> X["403"]
    S -- sim --> B{"Qual aba? [BEN-01]"}
    B -- sefaz --> S1["beneficio_fiscal: presente = 1<br/>empresa, CNPJ, norma, tipos, início, fim, processo"]
    B -- cppde --> C1["beneficio_cppde: presente = 1<br/>empresa, norma, resultado, publicação, renúncia,<br/>investimento, empregos, processo e origem da ligação"]
    S1 --> Q{"Busca informada? [BEN-01]"}
    C1 --> Q
    Q -- sim --> F["Filtra empresa, CNPJ, processo, norma e resultado,<br/>ou empresa, CNPJ, processo, norma, tipos e lei"]
    Q -- não --> P["Ordena e pagina em 50"]
    F --> P
    P --> L["Cada empresa com raiz liga para a ficha;<br/>linha da CODIN sem ligação fica na lista sem link"]
```

A página não expõe dado pessoal: as duas fontes são de pessoa jurídica. A data da última carga aparece na ficha e a base não entra no cálculo do score.

Na busca, a pontuação do CNPJ não impede o encontro: `BeneficiosFiscais::condicoes()` reduz a letras e números apenas
o valor comparado com a coluna `cnpj`, nas duas abas; os demais campos mantêm o termo original. Corrigido em 18/12/2026,
sem mudança de score.

## 19.2 Carga e ligação

```mermaid
flowchart TD
    A["tools/sefaz_beneficios.py"] --> A1["Consulta pública da SEFAZ-RJ (BEFIS)<br/>ou JSON baixado pela tela"]
    A1 --> A2["Registro com CNPJ de 14 dígitos<br/>e nome empresarial"]
    A2 --> A3{"CNPJ e nome válidos? [BEN-05]"}
    A3 -- não --> A4["Descarta e conta; a carga segue"]
    A3 -- sim --> A5["Hash do conteúdo; upsert em beneficio_fiscal;<br/>o que não veio na consulta vira presente = 0"]

    B["tools/codin_cppde.py"] --> B1["Planilha de resultados da CPPDE<br/>(leitura pelo openpyxl)"]
    B1 --> B2["Processo SEI, empresa, norma, resultado,<br/>renúncia, investimento, empregos..."]
    B2 --> B3{"Processo SEI aparece na SEFAZ<br/>com uma única raiz? [BEN-04]"}
    B3 -- sim --> B4["Liga por processo"]
    B3 -- não --> B5{"Nome exato leva a uma única raiz<br/>na SEFAZ? [BEN-04]"}
    B5 -- sim --> B6["Liga por nome_sefaz"]
    B5 -- não --> B7{"Nome já confirmado na<br/>empresa_cnpj_razao? [BEN-04]"}
    B7 -- sim --> B8["Liga por nome_receita"]
    B7 -- não --> B9["Fica com raiz nula;<br/>continua na base, não entra em ficha"]
    B4 & B6 & B8 & B9 --> B10["Upsert por hash da linha;<br/>o que sumiu da planilha vira presente = 0"]
```

As duas cargas são idempotentes e preservam histórico. Rodar a mesma consulta ou a mesma planilha de novo não duplica linhas. A coluna `cnpj_origem` diz qual caminho foi usado; o valor original dos campos que não são número fica em `*_texto`.

A lista de CNPJs que alimenta a carga local da Receita (`tools/doerj_vinculos.py --exportar`) soma contratadas do Diário e do SIGA, participantes de licitação, raízes com benefício presente na SEFAZ-RJ ou ligadas à CPPDE, beneficiários de emendas e contratados da ALERJ [BEN-06]. Aceita CNPJ alfanumérico, com 12 caracteres e dois dígitos finais, sem repetição. É por essa lista que a próxima carga local de `receita_socios.py` e `receita_vinculos.py` traz o cadastro e os sócios das empresas que só aparecem nessas fontes. Cada fonte opcional entra somente se sua tabela existir, e a lista antiga continua válida. A inclusão não altera o score nem os vínculos já calculados para as contratadas.

## 19.3 Na ficha e no grafo

```mermaid
flowchart TD
    F(["Ficha da raiz"]) --> D["Lê benefício_fiscal e beneficio_cppde<br/>com presente = 1 [BEN-02]"]
    D --> S["Seção Benefícios fiscais e incentivos:<br/>tabela SEFAZ + tabela CPPDE; texto de contexto,<br/>fora do score"]
    D --> G{"Há benefício da SEFAZ ou pedido deferido? [BEN-03]"}
    G -- não --> N["Sem nó de benefício;<br/>seções vazias continuam explicando"]
    G -- sim --> G1["Nó verde (retângulo) no anel externo de cima;<br/>até 4 e um '+N'; a CSP e o arrasto do grafo continuam"]
    G1 --> G2["Pedido deferido no mesmo processo é anexado<br/>ao nó da SEFAZ; pedido deferido sem par vira nó próprio"]
    G1 --> G3["Indeferido e baixado em diligência ficam<br/>na tabela da ficha, fora do grafo"]
    G1 --> E["JSON/GraphML levam o nó e a aresta<br/>beneficio_fiscal, sem CPF"]
```

O selo "só nas bases de benefícios" aparece quando não há ficha do Diário, fila do score nem contrato no SIGA. Nesse caso a ficha pode não ter sócio, contrato ou sanção: o quadro societário e os contratos são carregados das contratadas, não de toda empresa que recebe benefício.

## 19.4 Carga periódica

O `doerj_cron.py` chama `tools/doerj_beneficios.py --trabalho ...` depois da confirmação de CNPJ. O wrapper baixa e
carrega as duas bases; se uma fonte falhar, avisa, mantém os dados anteriores e continua com a outra, sem derrubar o
cron. A SEFAZ-RJ pode exigir navegador a partir do servidor; nesse caso a carga periódica daquela fonte continua
dependendo de execução local com `--navegador`.

## 19.5 Caminhos de verificação

```mermaid
flowchart TD
    R(["GET /painel/caminhos"]) --> S{"Sessão válida do painel? [ACE-03]"}
    S -- não --> X["403"]
    S -- sim --> L["Biblioteca de caminhos [BEN-07]<br/>dez trilhas com pergunta, passos, limites e fontes"]
    L --> B["/painel/beneficios: lista expansível de caminhos gerais [BEN-07]"]
    L --> F["Ficha da empresa: cartões da raiz [BEN-08]"]
    L --> C["Ficha do contrato: cartão do benefício da contratada [BEN-08]"]
    F --> G["Contrato, sanção, grupo, tempo,<br/>município, licitação, valores e fontes"]
    F --> DO{"Doação a eleito até R, com R<br/>dentro do mandato? [BEN-11]"}
    DO -- sim --> DC["Cartão de doação a eleito (uso restrito),<br/>fora do score"]
    DO -- não --> DN["Sem cartão"]
    DC --> FB["/painel/beneficios?doacao=1: só as raízes<br/>que disparam a mesma regra [BEN-12]"]
    B --> A["Lista expansível e roteiro copiável [BEN-09]"]
    F --> A
    C --> A
    A --> RS["Retorno estruturado: ajudou, não se aplica, já sabia [BEN-10]"]
    RS --> I["/interno/?p=retornos-caminhos"]
```

A biblioteca `/painel/caminhos` exige a sessão do painel e não é um fator de score. Os cartões da ficha da
empresa e da ficha do contrato são gerados por regras determinísticas [BEN-08]: contrato ou licitação com data
compatível com a fruição da SEFAZ, sanção com período compatível, outra raiz ligada com benefício, evento
societário ou abertura próximo ao início do benefício ou ao primeiro contrato, município da CPPDE diferente do
município da matriz, valores declarados e presença nas duas fontes. A CPPDE não informa vigência; por isso o
cartão não inventa intervalo quando a fonte não tem datas.

Cada trilha traz o fato que o acionou, o que conferir, o que aquilo não prova, a fonte e o endereço de
continuação. A lista é expansível (`details`/`summary`): sem JavaScript, todas as linhas ficam abertas e
legíveis; com JavaScript, a lista vira um índice compacto, cada linha abre ao clique e a âncora reabre a
trilha [BEN-09]. O roteiro pode ser copiado em texto puro, sem nome de pessoa física
nem CPF. O retorno é uma escolha fechada (ajudou, não se aplica ou já sabia), sem texto livre, com a sessão e o
CSRF do painel; fica em `caminho_feedback` (migração 071) e é lido em `/interno/?p=retornos-caminhos` [BEN-10].

Os limites ficam explícitos: endereço, telefone ou e-mail em comum podem ser de contabilidade ou escritório; sanção
de outro ente pode não alcançar o Estado; a Receita não publica a data de saída de sócio; a renúncia da CPPDE é
uma estimativa hipotética em cinco anos; o Diário costuma publicar apenas a vencedora da licitação. O caminho é
método para a conferência documental, não conclusão.

**Doação a eleito antes do benefício (T26, 18/12/2026, fora do score).** A data de referência R da raiz é a mais antiga
entre o início de fruição da SEFAZ e o protocolo da CPPDE com resultado deferido; sem nenhuma das duas, não há cartão
[BEN-11]. Uma linha de `empresa_doacao` com `eleito = 1` dispara quando é da própria empresa (`pj`), de sócio que já era
sócio (`era_socio = 'sim'`) ou do eleito sócio (`candidato`), a doação é de data até R (data ausente vale 1º/out do ano
da eleição; no eleito sócio a data é ignorada) e R cai dentro do mandato (`Empresas::mandatoEleito`: governador e vice
pelo `mandatoGovernador`, deputado de 1º/fev do ano seguinte a 31/jan do quinto ano, senador até 31/jan do nono). A
entrada de um sócio entre 1º/out da eleição e R e o mesmo doador (nome, CPF mascarado, ano e candidato) em outra raiz com
benefício só acrescentam frases; não disparam sozinhos. O texto traz ano, cargo e tipo, nunca nome de pessoa, de
candidato ou CPF. O filtro `doacao=1` de `/painel/beneficios` usa a mesma regra pura sobre as raízes com benefício
presente [BEN-12]. É uma indicação de onde conferir a ordem das datas, não de conduta: parlamentar em geral não concede
benefício, e empresas grandes doavam a muitos candidatos.
