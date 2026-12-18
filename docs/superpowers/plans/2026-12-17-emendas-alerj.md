# Emendas parlamentares da ALERJ na leitura por empresa

**Data:** 17/12/2026. **Estado:** especificado, não implementado. Requisitos RF-EMD-1 a RF-EMD-8 em `REQUIREMENTS.md`.

## Por quê

A ALERJ lançou em 17/12/2026 um portal de transparência novo (https://transparencia.alerj.rj.gov.br/). As emendas impositivas
estão nele em JSON aberto, com o CNPJ do beneficiário. O Lupa já lê fundação e associação privada na leitura por empresa
(16/12/2026), mas não sabe quais delas recebem dinheiro por indicação de deputado. A emenda liga três pontas que o projeto
não tinha juntas: deputado autor → entidade beneficiária → secretaria que executa.

## O que foi verificado (17/12/2026, curl local, sem login)

| Arquivo | Conteúdo | Medida |
|---|---|---|
| `https://cgpof.alerj.rj.gov.br/emendas/dados/anos.json` | lista dos exercícios: `ano`, `arquivo`, `atualizado`, `emendas` (contagem declarada), `total` | 2025 e 2026 |
| `https://cgpof.alerj.rj.gov.br/emendas/dados/emendas-<ano>.json` | uma linha por emenda: `emenda`, `identificador`, `autor`, `valor`, `orgao`, `uo`, `funcao`, `subfuncao`, `programa`, `acao`, `grupo_gasto`, `grupo_despesa`, `objeto`, `beneficiario`, `municipio`, `cnpj`, `converj`, `justificativa`, `modalidade`, `categoria`, `observacoes` | 2026: 1.182 emendas, R$ 221,8 mi; 2025: 856 |
| `https://cgpof.alerj.rj.gov.br/paineis/dados/indice.json` | índice das bases diárias; a execução está em `despesas-emendas-impositivas-<ano>.json` | 2026: 3.722 linhas; 2025: 2.812 |
| `https://cgpof.alerj.rj.gov.br/paineis/dados-fixos/indice.json` | bases fixas de exercícios fechados (`emendas-impositivas-2025.json`) | |

Formato comum: `{"colunas": [{"chave": ...}], "linhas": [[...], ...]}` — cada linha é uma lista na ordem de `colunas`.

Fatos medidos:

- **Só as modalidades 3 (Finalidade Definida) e 5 (OSC) trazem CNPJ.** 2026: 310 emendas com CNPJ (260 OSC, R$ 39,2 mi); 2025: 165
  (124 OSC, R$ 22,0 mi). Todos os CNPJs têm 14 dígitos. Execução direta, fundo a fundo e transferência especial vêm sem CNPJ.
- **O `identificador` da emenda é o `cod_emenda` da execução**: 1.182 de 1.182 em 2026 e 856 de 856 em 2025. A execução tem várias
  linhas por emenda (por fonte e natureza): somar.
- **A execução é da emenda, não do pagamento ao beneficiário.** Traz dotação, empenhado, liquidado e pago, sem o favorecido. "Pago"
  não prova que o dinheiro chegou à entidade (pode ter ido por convênio ou fundo). O painel diz isso onde mostra o número.
- `categoria`: vazia, "Revisada", "A Revisar" ou "Impedida" (2026: 48 impedidas). Impedimento é técnico (LDO), não acusação.
- 307 raízes de CNPJ distintas em 2025–2026. Medido na base de produção (17/12/2026): 51 já estão em `empresa_receita` (36 associações
  3999, 5 fundações 3069, 9 entes públicos 1xxx, 1 empresa); **40 têm contrato no SIGA** (R$ 1,66 bi somados, inflados por entes
  públicos); 42 têm sócios carregados; 21 aparecem no Diário; 17 no PNCP; **nenhuma** com sanção federal ou do SIGA.
- **Não verificado:** se a hospedagem alcança `cgpof.alerj.rj.gov.br` (o SSH recusou conexão no meio da medição). Primeira coisa a
  testar na implementação, com `curl` a partir do servidor. Se falhar, a carga vai pela máquina local, como a Receita.

## Desenho

Leitura pura, como `Sancionados`: **não cria fator, não muda peso, score nem padrão.** Sinal novo só depois de medido (seção
"Depois", P2).

### 1. Migração `075-alerj-emenda.sql` (e `instalar.sql` regenerado)

```sql
CREATE TABLE IF NOT EXISTS alerj_emenda (
  identificador VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'cod_emenda da ALERJ; casa com a execução',
  ano SMALLINT UNSIGNED NOT NULL,
  numero INT UNSIGNED DEFAULT NULL,
  autor VARCHAR(200) NOT NULL COMMENT 'deputado autor (agente público)',
  valor DECIMAL(16,2) NOT NULL,
  orgao VARCHAR(255) DEFAULT NULL, uo VARCHAR(255) DEFAULT NULL, acao VARCHAR(255) DEFAULT NULL,
  objeto TEXT, beneficiario VARCHAR(400) DEFAULT NULL, municipio VARCHAR(120) DEFAULT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'só com dígito verificador válido',
  modalidade VARCHAR(60) DEFAULT NULL, categoria VARCHAR(30) DEFAULT NULL,
  dotacao DECIMAL(16,2) DEFAULT NULL, empenhado DECIMAL(16,2) DEFAULT NULL,
  liquidado DECIMAL(16,2) DEFAULT NULL, pago DECIMAL(16,2) DEFAULT NULL,
  KEY ix_emenda_raiz (cnpj), KEY ix_emenda_ano (ano)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

`justificativa` e `observacoes` não entram (não servem ao cruzamento). Execução somada na própria linha da emenda (`dotacao` =
`dotacao_atualizada`); uma tabela só.

### 2. Coletor `tools/doerj_alerj_emendas.py --carregar`

- Molde de `tools/doerj_cgu.py`: `ligar()` de `doerj_prazos`, `cnpj_valido` de `doerj_contratacoes`, só stdlib (`urllib`, `json`).
- Lê `anos.json`; para cada ano, `emendas-<ano>.json` e a execução: `despesas-emendas-impositivas-<ano>.json` do índice diário; se o ano
  não estiver lá, `emendas-impositivas-<ano>.json` do índice fixo; sem nenhum dos dois, carrega a emenda com execução nula e avisa.
- **200 não é sucesso.** Um ano só é aceito se: o corpo é JSON com `colunas` e `linhas`; as colunas usadas existem; o número de linhas
  é igual ao `emendas` declarado em `anos.json`; e a execução cobre ao menos 95% dos identificadores. Ano recusado mantém os dados
  anteriores desse ano, imprime o motivo e não derruba o cron (saída 0, como a CGU).
- Grava por ano numa transação (`DELETE ... WHERE ano = %s` e `INSERT` em lotes) e `REPLACE INTO siga_extracao` com `('ALERJ-EMENDAS',
  <maior atualizado>, <linhas>, <agora>)`.
- CNPJ: só dígitos; com 14 dígitos e DV válido entra; senão `NULL`, contado no resumo impresso (`cnpj_invalido`).
- `--arquivos PASTA` usa JSONs já baixados (mesmos nomes do site), para teste e para a carga pela máquina local.
- User-Agent genérico (`portal-normas-doerj (carga diaria)`), sem dado do usuário.

### 3. Cron e Receita

- `tools/doerj_cron.py`: passo `("doerj_alerj_emendas.py", ["--carregar"])` logo depois do `doerj_cgu.py`, com o comentário no padrão dos
  vizinhos (fonte, data, "se falhar, ficam os anteriores").
- `tools/doerj_vinculos.py --exportar`: acrescentar `UNION SELECT cnpj FROM alerj_emenda WHERE cnpj IS NOT NULL` (tolerante à tabela
  ausente, como `siga_participante`), para a próxima carga da Receita trazer cadastro e sócios das 256 raízes que faltam.

### 4. `app/Emendas.php` (classe final, estática, molde de `Sancionados`)

- `porRaiz(string $raiz): array` — emendas da raiz, mais recentes primeiro.
- `lista(string $filtro = 'todos', int $limite = 300): array{linhas, resumo}` — um item por raiz beneficiária **privada**: natureza
  2xxx ou 3xxx em `empresa_receita`; sem cadastro da Receita, entra se alguma emenda é da modalidade 5 (marcado "sem cadastro da
  Receita"); ente público (1xxx) e modalidade 3 sem cadastro ficam fora. Campos: raiz, nome (Receita ou beneficiário), natureza,
  emendas (n), valor, pago, autores (distintos), órgãos executores, impedidas (n), contratos SIGA (n, valor, unidades — com
  `Empresas::sigaValido('s.')`), sanção (federal PJ ou SIGA, qualquer vigência, com a data). Ordem: valor das emendas.
- Filtros: `todos`, `contrato` (tem contrato no SIGA), `sancao` (tem sanção), `impedida` (tem emenda impedida).
- `resumo`: entidades, emendas, valor, com contrato, com sanção, sem cadastro da Receita, data da carga (`siga_extracao`).

### 5. Painel (área restrita)

- Rota `/painel/emendas` (`app/Views/painel/emendas.php`): título, aviso de fonte e limite (ver abaixo), filtros como links `<a href>`
  com `?f=`, tabela com a entidade ligada à ficha (`/painel/empresa/<raiz>`), colunas do item acima. Lista vazia diz por quê (base não
  carregada x filtro sem resultado). Entrada no menu do painel (`app/Views/painel/_layout.php`), logo depois de "Sanções".
- Ficha da empresa, etapa 03 (fontes): bloco "Emendas parlamentares (ALERJ)" só quando há emenda — ano, número, autor, valor, objeto,
  órgão executor, empenhado e pago, categoria; link para a consulta da ALERJ.
- Aviso, nas duas telas: "Dados das emendas impositivas publicados pela ALERJ em <data da carga>. O valor pago é da emenda, não
  prova o repasse à entidade. Emenda 'Impedida' tem impedimento técnico, não indica irregularidade. Receber emenda não é indício."
- Manual do painel: seção nova no capítulo das fontes, com o mesmo aviso e o que cada coluna quer dizer; regerar o HTML.

### 6. Provas

- `tests/test_alerj_emendas.py` (unittest, roda no CI por `discover`), fixtures em `tests/fixtures/alerj/` com 3 a 5 emendas
  **fictícias** (nomes e CNPJs inventados com DV válido; nada real no repositório): lê colunas por nome; soma a execução por emenda;
  CNPJ com DV errado vira `NULL` e é contado; recusa HTML com 200, JSON sem `linhas`, coluna faltando e contagem diferente da
  declarada; ano sem execução carrega com execução nula; carga com `tests/banco_teste.py` substitui só o ano do arquivo e grava `siga_extracao`.
- `tests/provar_emendas.php`: com banco de teste, `lista` exclui ente público, inclui OSC sem Receita marcada, cada filtro devolve o
  esperado, `porRaiz` ordena por ano; contrato cancelado não conta.
- `tests/provar_painel_http.php`: `/painel/emendas` dá 403 sem sessão e 200 com sessão, com a tabela no HTML cru; a ficha de uma raiz
  com emenda tem o bloco e uma sem emenda não tem.
- `php -l` nos arquivos novos e a migração aplicada num banco limpo pelo `instalar.sql`.

### Aceite

Testes acima verdes no CI. Em produção: migração 075 aplicada, uma carga com 2025 e 2026 (contagens 856 e 1.182), `/painel/emendas`
lido com sessão, conferido que o número de entidades com contrato bate com a medida desta página (40 raízes antes do filtro de
natureza; depois do filtro, o número novo vai para o `STEPS.md`).

## Depois (P2, cada um medido antes de virar regra)

- Emenda e contrato no **mesmo órgão** no mesmo ano (exige casar o nome do órgão da ALERJ com a unidade do SIGA; medir o casamento).
- Sócio ou dirigente da entidade beneficiária em comum com fornecedor do Estado (`empresa_socio`, depois da carga da Receita).
- Entidade aberta pouco antes da primeira emenda; concentração de emendas de um só autor numa entidade.
- CADIM (sancionados da ALERJ) como fonte de `Sancionados`, só pessoa jurídica: o campo "CNPJ" da página traz CPF de pessoa física.

## Fora de escopo

Folha e benefícios dos deputados; contratos da própria ALERJ (56, exportação só pela ação Livewire); convênios da ALERJ (2 registros).
