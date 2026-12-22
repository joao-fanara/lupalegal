# 14 · Ficha da empresa no painel (`/painel/empresa/...`)

Código: `app/Views/painel/empresa.php`, `app/Views/painel/_pecas.php`, `app/Views/painel/_grafo.php` e, em `app/Empresas.php`, `ficha`, `linhaDoTempo`, `coincidenciasTempo`, `doacoes`, `indicioA`, `capacidadeEconomica`, `inexigibilidades`, `sociosEmSancionadas`, `fraseSocioSancionada`.
Os fatores e a pontuação da ficha são os do [score por empresa](02-score-empresa.md). Esta página cobre o que a ficha calcula **além** do score. Quase tudo aqui é **contexto fora do score**: não soma pontos.
Cada `[FIC-nn]` está no [catálogo](regras.json).

A função `Empresas::ficha` também calcula alertas, troca de nome, pistas de CNPJ e o gráfico de vigências, mas a ficha **do painel** não os mostra (são da ficha pública `/empresas/...`), por isso ficam fora daqui.

**Ordem narrativa (13/12/2026).** A ficha restrita é renderizada em sete etapas, na ordem do HTML: identidade, motivo da triagem, fontes, relações, composição societária, contratações e o que conferir. A ordem é só apresentação: não muda cálculo, pesos, fatores, limiares, fontes nem regras de casamento, e a ficha pública `/empresas/...` não participa.

## 14.1 Abertura da ficha

```mermaid
flowchart TD
    A(["/painel/empresa/ + raiz alfanumérica de 8 caracteres<br/>ou CNPJ alfanumérico de 14 [ACE-15]"]) --> F["Procura a empresa na fila do score,<br/>no Diário e no SIGA"]
    F --> D["Ficha do Diário: a raiz inteira (matriz e filiais)<br/>e nomes sem CNPJ achados pela razão social,<br/>INCLUSIVE os de origem aproximada [FIC-03]"]
    F --> Q{"Está na ficha do Diário, na fila do score,<br/>no SIGA com CNPJ de 14 dígitos<br/>ou nas bases de benefícios? [FIC-01]"}
    Q -- não --> N404["404: não aparece no acervo<br/>(Diário desde 2019, SIGA desde 2011,<br/>benefícios carregados);<br/>não quer dizer que nunca contratou"]
    Q -- sim --> BQ{"Só nas bases de benefícios,<br/>sem ficha, fila ou SIGA? [FIC-01]"}
    BQ -- sim --> BS["Selo 'só nas bases de benefícios'"]
    BQ -- não --> SS{"Origem siga na fila,<br/>ou sem contrato lido no Diário? [FIC-02]"}
    SS -- sim --> SEL["Selo 'só no SIGA'"]
    SS -- não --> FI["Ficha completa"]
    SEL --> FI
    BS --> FI
    FI --> RJ{"Razão social com recuperação judicial,<br/>liquidação ou falência? [FIC-11]"}
    RJ -- sim --> AV["Aviso no topo (não é fator)"]
    FI --> V["Valor no SIGA: o da fila; fora da fila,<br/>soma dos contratos da raiz com CNPJ de 14 dígitos [FIC-04]"]
```

Diferença para auditoria: o score exclui o CNPJ achado por nome **aproximado** [EMP-01], mas a ficha o inclui [FIC-03]. A ficha pode mostrar contratos que não entram no score da mesma raiz.

## 14.2 Bloco "Para a triagem" e órgão citado

```mermaid
flowchart TD
    T(["Bloco Para a triagem [FIC-05]<br/>só fatos com fonte, sem pontos nem cor"]) --> T1["Situação na Receita e abertura"]
    T --> T2["Sanções: quantas vigentes e anteriores,<br/>e a primeira vigente (tipo e órgão)"]
    T --> T3["Órgãos contratantes [FIC-09]: Diário (entidades com contrato)<br/>+ SIGA (unidade SIGLA - NOME), unidos pela sigla;<br/>até 12, do que mais contratou ao que menos"]
    T --> T4["Valor no SIGA [FIC-04]"]
    T --> T5["Nº de fatores e nº de vínculos"]
    T3 --> SG["Sigla da pasta do Diário = sigla do SIGA quando<br/>o nome por extenso casa (chave de 8+ letras;<br/>com várias, a mais usada) [FIC-08]"]

    O(["?orgao=SIGLA (2 a 20 caracteres)"]) --> C{"A sigla da base casa com a citada? [FIC-06]<br/>igual, OU equivalente cadastrada (SETRAM = SETRANS,<br/>SEE = SEEDUC) [FIC-07], OU seguida de hífen"}
    C -- sim --> UP["Contrato sobe para o topo da lista;<br/>órgão destacado e contado"]
    C -- não --> KEEP["Fica na ordem de antes (nada some)"]
```

## 14.3 Resumo de triagem (`?resumo=1`)

```mermaid
flowchart LR
    R(["?resumo=1"]) --> L["Contratos do Diário e do SIGA juntos,<br/>do mais recente ao mais antigo"]
    L --> Q{"Há órgão citado?"}
    Q -- sim --> L1["Só os do órgão citado"]
    Q -- não --> L2["Todos"]
    L1 & L2 --> M["Até 10 na tela; o resto fica para a ficha completa [FIC-10]"]
    M --> TX["Texto para copiar: triagem, sanções e contratos;<br/>leva só a instituição de quem consultou,<br/>nunca o nome da pessoa"]
```

## 14.4 Linha do tempo e coincidências de datas

```mermaid
flowchart TD
    E(["Eventos da raiz"]) --> R1["Receita, comparando edições mensais:<br/>abertura, situação, sede, natureza, razão social,<br/>entrada e saída de sócio (com nome, CPF mascarado<br/>e qualificação, só no painel) [FIC-14]"]
    E --> R2["Contratos do Diário, na data de início [FIC-15]:<br/>início da vigência, senão início, assinatura<br/>ou publicação do 1º instrumento"]
    E --> R3["Licitações e sanções"]
    R1 & R2 & R3 --> ORD["Ordem por data; sem data por último"]
    ORD --> P{"Ente público (natureza 1xxx)?"}
    P -- sim --> X["Sem coincidências"]
    P -- não --> C["Coincidências [FIC-16], fora do score:<br/>sócio entrou até 180 dias antes do 1º contrato;<br/>abertura até 365 dias antes do 1º contrato;<br/>situação passou a Ativa até 365 dias antes;<br/>sócio entrou ou saiu até 180 dias depois<br/>do início de uma sanção"]
```

## 14.5 Doações eleitorais (TSE): indícios D, B e A

Fora do score. Ente público e consórcio não recebem os indícios D e A.

```mermaid
flowchart TD
    L(["Linhas de doação da raiz (empresa_doacao)"]) --> D0{"Candidato eleito que já era sócio,<br/>para deputado estadual ou federal (4 anos)<br/>ou senador (8 anos)?"}
    D0 -- sim --> D1{"Contrato iniciado de 1º/fev do ano seguinte<br/>a 31/jan do fim do mandato? [FIC-17]"}
    D1 -- sim --> DD["Indício D (Constituição, art. 54)"]

    L --> B0{"2 ou mais sócios distintos (nome + CPF mascarado),<br/>que já eram sócios, ao mesmo candidato<br/>na mesma eleição? [FIC-18]"}
    B0 -- sim --> BB["Indício B"]
    BB --> BF{"Mesmo sobrenome entre os doadores<br/>ou com o candidato?"}
    BF -- sim --> BFa["Acrescenta: pode ser família"]

    L --> A0{"Doação da empresa, ou de sócio que já era sócio,<br/>a candidato ELEITO?"}
    A0 -- sim --> A1{"Cargo"}
    A1 -- "governador ou vice" --> A2["Mandato [FIC-20]; vale contrato com<br/>qualquer órgão do Executivo"]
    A1 -- "deputado ou senador" --> A3["Mandato do parlamentar; vale só contrato<br/>com a pasta que ele chefiou, no período<br/>em que foi titular (pasta_titular)"]
    A2 & A3 --> A4{"Contrato iniciado no mandato que seja<br/>o 1º da empresa com o órgão depois da doação,<br/>OU contratação direta ou emergencial no SIGA? [FIC-19]"}
    A4 -- sim --> AA["Indício A"]
    A0 -.-> DT["Data da doação ausente: 1º/out<br/>do ano da eleição [FIC-21]"]
```

Mandato do governador [FIC-20]: eleitos até 2018, de 1º/jan do ano seguinte a 31/dez do 4º ano; eleitos em 2022, até 05/01/2027; de 2026 em diante, de 06/01 a 05/01 (EC 111/2021).

## 14.6 Capacidade econômica, inexigibilidades e grafo

```mermaid
flowchart TD
    K(["Cadastro da Receita da raiz"]) --> K0{"Ente público?"}
    K0 -- sim --> KX["Sem bloco de capacidade<br/>nem de inexigibilidade"]
    K0 -- não --> K1["Valor contratado no SIGA por ano (linhas válidas);<br/>vale o ano de maior valor"]
    K1 --> K2{"ME ou EPP e o ano passa de R$ 4,8 milhões? [FIC-22]"}
    K2 -- sim --> KA["Aviso: teto da EPP é de receita, não de contrato"]
    K1 --> K3{"Valor do ano de 100 vezes o capital social ou mais? [FIC-23]"}
    K3 -- sim --> KB["Aviso: sociedades de profissionais<br/>têm capital baixo por natureza"]
    K0 -- não --> I1{"Contratada por inexigibilidade no SIGA<br/>em 2 unidades ou mais? [FIC-24]"}
    I1 -- sim --> IB["Lista das unidades, por valor<br/>e, havendo série, o alerta (20-inexigibilidade-serie)"]

    G(["Grafo de relações [FIC-25]"]) --> G1["Até 6 sócios, 8 vinculadas, 8 órgãos, 6 sanções;<br/>o excedente vira um nó '+N'"]
    G --> G2["Vinculada liga pelo sócio em comum quando o<br/>nome dele aparece no detalhe; senão, pelo tipo"]
    G --> G3["Candidatos dos indícios A, B e D"]
    G --> G4["Até 4 tomadas de contas que citam o CNPJ<br/>da raiz no texto (nunca por nome) [FIC-26]"]
    G --> G5["Benefícios fiscais e incentivos no anel externo de cima;<br/>só pedido deferido da CPPDE vira nó [BEN-03]"]
```

## 14.7 Outras seções da ficha

| Seção | Regra |
|---|---|
| Vínculos com outras contratadas | Todos os pares da raiz no cálculo do governo inteiro; dono em comum primeiro, depois mais órgãos em comum [FIC-12] |
| Sócio em comum com empresa sancionada | Contexto, **fora do score**, só com sessão. Pessoa (nome e CPF mascarado) sócia da raiz e de outra raiz que não é ente público e tem sanção (SIGA ou CEIS/CNEP); a frase compara a entrada e a saída da pessoa na outra empresa com a data da sanção mais grave [FIC-28]. Depois de "Vínculos com outras contratadas", na etapa das relações; as "Sanções" ficam na etapa anterior, das fontes; fora do resumo de triagem e de toda página pública |
| Benefícios fiscais e incentivos | Contexto, **fora do score**. A etapa das fontes lê a SEFAZ-RJ (benefícios de ICMS) e a CODIN/CPPDE (pedidos e decisões) pela raiz, só as linhas presentes; o grafo põe até 4 nós no anel externo de cima, e só pedido deferido vira nó de incentivo [BEN-02] [BEN-03]. O detalhe das fontes, da ligação e da tela está em [19-beneficios](19-beneficios.md) |
| Decisões do TCE-RJ e cobertura da coleta | Votos e acórdãos que citam o CNPJ da raiz (`tcerj_voto`), contexto **fora do score**, com a classificação automática avisada na tela. A página `/painel/tcerj` (só com sessão) mostra a cobertura da coleta: elegíveis, consultas por status, idade da última consulta válida e descartes; leitura pura, nada ali muda score, fila ou classificação |
| Servidores com nome igual | Só aparece quando o fator de servidor existe no score [FIC-13] |
| Preço de medicamento | Contexto, **fora do score**. Compras de comprimido e cápsula da empresa (`preco_medicamento`, migração 059, carregada por `tools/doerj_preco_medicamento.py`) que ficaram **1,5 vez ou mais** acima da mediana nacional do Banco de Preços em Saúde no mesmo ano (só com 5 ou mais compras) **ou** acima do menor preço pago por outra contratação do Estado no mesmo ano. Até 20 linhas, ordenadas pelo excesso estimado `(preço - referência) x quantidade` (com as duas referências, usa a maior); o resumo diz quantas das compras com comparação destoam. Seção só aparece se alguma destoa. Genérico e marca, importação por falta do produto e compra pequena explicam parte das diferenças, e o SIGA não informa a marca. [FIC-27] `PrecoMedicamento::daEmpresa` |
| Sócios | Todos os sócios da Receita, com CPF mascarado e qualificação |
| Score e fatores | Ver [05-revisao](05-revisao.md), exibição dos fatores [REV-09] |
