# Contratos da ALERJ na leitura por empresa

Especificado em 18/12/2026. Requisitos RF-ACT-1 a RF-ACT-7 no `REQUIREMENTS.md`.

## Por quê

A ALERJ publica os contratos em vigor com o CNPJ do contratado. Cruzar com o Lupa mostra quem fornece ao Legislativo **e** ao
Executivo, com que sanções e vínculos. A ALERJ é outro Poder: contrato com ela não é indício e não entra no score.

## O que foi verificado (18/12/2026, curl local, sem login)

- Página `https://transparencia.alerj.rj.gov.br/orcamento-e-financas/contratos/dados`, HTML do Laravel Livewire. A paginação funciona por
  GET: `?contratos=1`, `?contratos=2`, `?contratos=3` (25 + 25 + 6). Não precisa da ação Livewire `exportContracts`.
- O texto "**56 contratos encontrados**" traz o total. Cada contrato é um `<article>` com, em ordem, parágrafos `Número original` /
  `<h3>` número / tipo ("Despesa"), `Valor do contrato` / "R$ 1.234,56", `Nome do contratado` / nome / documento (só dígitos, parágrafo
  opcional), `Situação` / situação, `Objeto` / objeto; dentro de `<details>`, pares `<dt>`/`<dd>`: Data início, Data fim, Fiscal, Nome
  contratante, Modalidade de licitação, Visualizar documento.
- Em 18/12/2026: 56 contratos, todos "Em Vigor" e do tipo "Despesa"; R$ 124,5 mi; 55 com documento de 14 dígitos (40 raízes) e 1 com
  6 dígitos. **Data início, Data fim, Fiscal e Visualizar documento vêm "-" nos 56.** A situação só oferece "Em Vigor": a página mostra
  os contratos vigentes, não o histórico. O número traz o ano em 54 (2021 a 2026; um "02/20024" com erro de digitação na origem).
- Licitações (`/licitacoes`) não trazem CNPJ na lista; obras (`/obras`) está vazia ("nenhuma obra" de 2022 a 2026). Fora desta etapa.

### Medição em produção (18/12/2026, antes de implementar)

Das 40 raízes: 26 com contrato no SIGA (R$ 1,73 bi no Executivo), 18 com contratação no Diário, 30 na Receita, 29 com sócios carregados,
12 no score por empresa (3 médio, 9 baixo), 55 pares de vínculo societário com alguma delas, 0 beneficiárias de emenda. Sanções: 5
raízes, quase tudo advertência e multa do SIGA; 1 impedimento federal vigente (CEIS, esfera federal) e 1 municipal já decorrido. Nenhum
registro do CADIM.

## Desenho

Leitura pura: **não cria fator, não muda peso, score nem padrão.** Sem data de início, não há como saber se o contrato foi assinado
durante uma sanção.

### 1. Migração `078-alerj-contrato.sql` (e `instalar.sql` regenerado)

Confira antes de criar se o 078 está livre no `origin/main` (outra sessão também cria migrações); se não estiver, use o próximo livre e
corrija as referências.

```sql
CREATE TABLE IF NOT EXISTS alerj_contrato (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(40) NOT NULL COMMENT 'número original, como a ALERJ publica',
  cnpj CHAR(14) NOT NULL COMMENT 'só com dígito verificador válido',
  contratado VARCHAR(300) NOT NULL,
  valor DECIMAL(16,2) DEFAULT NULL,
  objeto TEXT,
  modalidade VARCHAR(120) DEFAULT NULL,
  situacao VARCHAR(40) DEFAULT NULL,
  tipo VARCHAR(40) DEFAULT NULL,
  inicio DATE DEFAULT NULL, fim DATE DEFAULT NULL COMMENT 'vazios na origem em 18/12/2026; gravados se aparecerem',
  visto_primeiro DATE NOT NULL, visto_ultimo DATE NOT NULL COMMENT 'a página só mostra os vigentes; saiu da lista = visto_ultimo antigo',
  UNIQUE KEY uq_alerj_contrato (numero, cnpj), KEY ix_alerj_contrato_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Coletor `tools/doerj_alerj_contratos.py --carregar [--arquivos PASTA]`

- Molde de `tools/doerj_alerj_cadim.py`: `ligar()`, `cnpj_valido`, só stdlib; `_baixar` com timeout de 15 s (um dos dois IPs da ALERJ não
  responde); pausa de 2 s entre páginas; User-Agent `portal-normas-doerj (carga diaria)`.
- Lê a página 1, extrai o total declarado ("N contrato(s) encontrado(s)"), busca `?contratos=2..ceil(N/25)`. `--arquivos PASTA` lê
  `contratos-1.html`, `contratos-2.html`... já baixados.
- **200 não é sucesso.** A carga inteira é recusada (nada gravado, motivo impresso, saída 0 como CADIM e emendas) se: falta o total
  declarado; alguma página não tem `<article>` quando deveria; um cartão sai do formato (sem número, sem nome, valor ilegível); a soma
  dos cartões lidos difere do total declarado; o total é menor que 20 ou menor que 80% dos `visto_ultimo` da carga anterior.
- Documento: só dígitos; 14 dígitos com DV válido entra; **qualquer outro é descartado sem gravar nem imprimir o documento ou o nome**
  (pode ser pessoa física), só contado (`descartados`).
- Data "-" vira NULL; data dd/mm/aaaa vira DATE. Valor "R$ 1.234,56" vira decimal.
- Gravação numa transação: `INSERT ... ON DUPLICATE KEY UPDATE` por (numero, cnpj), atualizando os campos e `visto_ultimo` = hoje;
  `visto_primeiro` só na inserção. Contrato que saiu da lista fica, com o `visto_ultimo` antigo. `REPLACE INTO siga_extracao`
  `('ALERJ-CONTRATOS', hoje, <lidos>, agora)`.
- Resumo impresso: lidos, gravados, novos, descartados, total declarado.

### 3. Cron e Receita

- `tools/doerj_cron.py`: passo `("doerj_alerj_contratos.py", ["--carregar"])` logo depois do CADIM, com comentário no padrão.
- `tools/doerj_vinculos.py --exportar`: `UNION SELECT cnpj FROM alerj_contrato` (tolerante à tabela ausente, como `alerj_emenda`), para a
  Receita trazer as 10 raízes que faltam.

### 4. `app/AlerjContratos.php` (classe final, estática, molde de `Emendas`)

- `porRaiz(string $raiz): array` — contratos da raiz, os vigentes (visto na última carga) primeiro, depois por valor.
- `lista(string $filtro = 'todos'): array{linhas, resumo}` — um item por raiz: raiz, nome (Receita ou contratado), contratos (n), valor,
  vigentes (n), modalidades, objetos (até 3), contratos no SIGA (n, valor, com `Empresas::sigaValido('s.')`), sanções
  (`Empresas::sancoesDe`: n e se alguma é vigente), vínculos (pares em `empresa_vinculo`), nível no score por empresa (do
  `Empresas::riscosEmCache()`, só se já estiver em cache: não dispara o cálculo). Ordem: valor.
- Filtros: `todos`, `executivo` (tem contrato no SIGA), `sancao` (tem sanção em qualquer fonte), `vinculo` (tem par de vínculo),
  `fora` (nenhum contrato visto na última carga).
- `resumo`: raízes, contratos, valor, com contrato no SIGA e valor no SIGA, com sanção, com vínculo, data da última carga, descartados.
- `aviso(?string $carga)`: "Contratos em vigor publicados pela ALERJ, lidos em <data>. A ALERJ é o Poder Legislativo: contratar com ela
  não é indício e não entra no score. A página da ALERJ não traz data de início nem de fim; por isso não dá para saber se um contrato foi
  assinado durante uma sanção."
- Tabela ausente (migração não aplicada): tudo vazio, sem quebrar.

### 5. Painel (área restrita)

- Rota `/painel/alerj-contratos` (`app/Views/painel/alerj-contratos.php`): título "Contratos da ALERJ", aviso, resumo, filtros como links
  `<a href>` com `?f=`, tabela com a empresa ligada à ficha. Lista vazia diz por quê. Menu do painel logo depois de "Emendas".
- Ficha da empresa, etapa 03: bloco "Contratos com a ALERJ" só quando há contrato — número, valor, objeto, modalidade, situação e se
  ainda aparece na página; aviso; link para a consulta da ALERJ.
- Manual: seção 33.1 "Contratos da ALERJ" (depois das emendas), com o aviso e as colunas; catálogo de fluxos `25-contratos-alerj.md`
  com as regras (ACT-01...), regerar os gerados.

### 6. Provas

- `tests/test_alerj_contratos.py` com fixtures **fictícias** em `tests/fixtures/alerj-contratos/` (2 páginas no formato acima, nomes e
  CNPJs inventados com DV válido, um documento curto): lê os campos; descarta o documento curto sem que ele apareça na saída; recusa
  total ausente, soma diferente do total, cartão fora do formato e queda abaixo de 80%; carga no banco de teste insere, a segunda carga
  atualiza `visto_ultimo` sem mexer em `visto_primeiro` e mantém o que saiu da lista.
- Prova PHP de `AlerjContratos` (`tests/provar_alerj_contratos.php`): filtros, `fora`, tabela ausente, contrato cancelado no SIGA não conta.
- `tests/provar_painel_http.php`: rota 403 sem sessão e 200 com sessão, tabela no HTML cru; ficha com e sem o bloco.
- `tests/provar_menu_painel.php` com a entrada nova.

### Aceite

Testes verdes. Em produção: migração aplicada, uma carga com 56 lidos (ou o que a página disser no dia), 55 gravados e 1 descartado, 40
raízes; o resumo de `lista` bate com a medição acima (26 com SIGA, 5 com sanção).

## Depois (P2)

- Contratos encerrados: a página só mostra os vigentes; o histórico vem do `visto_ultimo`. Pedir à ALERJ, por LAI, as datas e os
  contratos encerrados.
- Licitações da ALERJ (editais, resultados e atas em arquivo, sem CNPJ na lista).
