# 15 · Busca e filtros

Código: `app/Views/painel/empresas.php`, `app/Views/painel/_pecas.php` (`pn_acervo`, `pn_sancoes_fora`, `pn_sugestoes`, `pn_resultado_processo`), `Empresas::palavrasBusca`, `trechoPrimeiro`, `porProcesso` e `TomadasContas::materias`, `empresasPorProcessos`.
Telas: `/painel/empresas` (com `q` ou `processo`), `/painel/busca` (só redireciona, [ACE-11]) e `/painel/tomada-de-contas`.
Cada `[BUS-nn]` está no [catálogo](regras.json).

## 15.1 Busca por nome ou CNPJ em `/painel/empresas`

```mermaid
flowchart TD
    Q(["Termo q (até 120 caracteres)"]) --> P["Palavras [BUS-01]: sem acento, 2 letras ou mais,<br/>sem de/da/do/e/ltda/me/sa/eireli,<br/>salvo sigla de 2 a 4 maiúsculas"]
    P --> F1["1. Fila do score com os filtros [BUS-03]:<br/>nível, pasta, fator, e todas as palavras no nome<br/>ou os dígitos no CNPJ"]
    F1 --> O1["Termo inteiro no nome primeiro [BUS-02];<br/>depois a ordem da fila; 25 por página"]
    P --> F2{"3 caracteres ou mais,<br/>ou 8 dígitos ou mais?"}
    F2 -- não --> CURTO["Não procura no acervo"]
    F2 -- sim --> AC["2. Acervo fora da fila [BUS-04]:<br/>Diário (CNPJ escrito ou pela razão, sem o aproximado), até 30<br/>SIGA (CNPJ de 14 dígitos), até 30<br/>sem repetir quem está na fila; ente público marcado"]
    AC --> SF["3. Sanções de empresas fora da fila e do acervo [BUS-05]:<br/>só CNPJ de 14 dígitos (CEIS, CNEP, SIGA);<br/>vigentes primeiro; até 30"]
    SF --> SU{"Nada achado na fila nem no acervo,<br/>termo não curto e menos de 8 dígitos?"}
    SU -- sim --> SG["4. Você quis dizer [BUS-06]: cada palavra contida<br/>no nome ou, com 5+ letras, a até 2 letras de diferença;<br/>ao menos uma aproximada; até 5, uma por raiz"]
    O1 & AC & SF & SG --> MSG["Mensagem de lista vazia [BUS-09]:<br/>separa 'caiu no filtro', 'está no acervo sem indício',<br/>'só há sanção', 'termo curto' e 'nada no acervo'"]
```

Pessoa física nunca entra nas listas fora da fila: só CNPJ de 14 dígitos (CPF tem 11).

## 15.2 Busca por número de processo

```mermaid
flowchart TD
    E(["processo (até 60 caracteres)"]) --> D["Só os dígitos"]
    D --> L{"Entre 8 e 40 dígitos? [BUS-07]"}
    L -- não --> CURTO["Pede pelo menos 8 dígitos"]
    L -- sim --> S16{"16 dígitos?"}
    S16 -- sim --> SEI["Lê como SEI-XXXXXX/XXXXXX/XXXX<br/>e procura por trecho"]
    S16 -- não --> NUM["Compara os dígitos do processo escrito<br/>(sem SEI, hífen, barra, ponto e espaço)"]
    SEI & NUM --> DI["Diário: instrumentos e licitações do processo;<br/>CNPJ escrito ou pela razão, sem o aproximado;<br/>uma linha por empresa, com os papéis"]
    SEI & NUM --> SI["SIGA: fornecedores com CNPJ de 14 dígitos<br/>no mesmo processo, até 30"]
    DI & SI --> NV["Nível da fila ao lado de cada empresa,<br/>ou 'sem indício na fila' [BUS-08]"]
```

## 15.3 Tomada de contas

```mermaid
flowchart LR
    M(["Matérias classificadas (11-tomada-de-contas)"]) --> F["Filtros [BUS-10]: ano, pasta, categoria;<br/>30 por página"]
    M --> P["Processos citados → empresas [BUS-11]:<br/>8 a 40 dígitos; Diário sem aproximado;<br/>SIGA com CNPJ de 14 dígitos"]
```
