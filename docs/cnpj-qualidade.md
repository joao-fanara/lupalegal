# Qualidade do CNPJ das empresas contratadas (26/11/2026)

Medido em produção em 26/11/2026: de 14.336 nomes sem CNPJ no texto, 14.210 resolvidos (SIGA 8.408, razão social 5.205,
aproximada 597 — fora do score); 126 sem nada, quase todos lixo da extração.

## 1. Nome limpo na extração (`limpar_nome_empresa`, `tools/doerj_contratacoes.py`)

Só corta, nunca inventa. Roda em `empresa_instrumento` e `empresas_licitacao`; nome `None` não vira linha em
`contratacao_empresa`, **salvo se o texto trouxe CNPJ válido** (a empresa existe: fica o nome original, como antes).

| Padrão | Exemplo | Por que é seguro |
|---|---|---|
| número do instrumento na frente: um ou mais números terminando em ano (19xx/20xx), com "nº" opcional | `05 2023 hurhc dbv comercio` -> `dbv comercio` | exige o ano; `99 TAXIS`, `3M`, `4 X 4` não têm ano e ficam |
| sigla da unidade logo depois do ano: 2 a 8 letras, no máximo 1 vogal a cada 3 letras (`hurhc`), e só se o resto ainda for nome | `... 2023 hurhc dbv ...` | `ALFA`, `HEMORIO`, `BRT SERVICOS LTDA` ficam |
| endereço depois do nome: `NN andar`, `CEP dígitos`, `sala N`, `, rua/avenida/av` | `ALFA LTDA, CEP 20000-000` -> `ALFA LTDA` | "avenida" só corta depois de vírgula: `CONSTRUTORA AVENIDA LTDA` fica |
| endereço na frente: o nome vem depois do CEP ou da UF | `13º andar, Centro/RJ, CEP ..., e TRIVALE ...` -> `TRIVALE ...` | só quando antes do marcador não há palavra distintiva |
| `...`, `Onde se lê`, `Leia-se` depois do nome (retificações) | `7Lan ... Ltda... Onde se lê` | corta depois da forma jurídica |
| 5+ dígitos soltos no fim (CPF, matrícula) | `ASSESSORIA ... 20804943` | |
| 6 a 13 dígitos na frente seguidos de nome: pedaço de CPF/CNPJ de pessoa -> `None` | `31 426 322 deborah dantas montes` | CNPJ completo (14) colado na frente: sai o número, fica o nome |
| sem palavra distintiva -> `None` | `ltda`, `contratacao`, `autarquia federal`, `publico de direito publico`, `servicos ltda`, `10 vagas` | distintiva = qualquer coisa fora de forma jurídica, conectivo e lista de termos genéricos (`_GENERICAS`) |

Desvio da regra "menos de 2 palavras com 3+ letras -> None": ela derrubava empresas reais de uma palavra ou de
siglas (`OI S.A`, `G.M.K LTDA`, `DE SÁ SERVIÇOS LTDA`, `WEBTRIP`, `CWR`). Vale o mínimo de 3 caracteres distintivos
(2 com forma jurídica), e termos genéricos não contam.

MEI no formato `NN.NNN.NNN NOME` (8 dígitos: a razão social do MEI na Receita) **fica** como empresa (decisão de
26/11/2026, commit `3cad8bb`); só outros pedaços de número colados (CPF etc.) são descartados.

### Reprocessar (produção)

Migração 049 antes de tudo (aumenta `criterio` para 160 caracteres e documenta a origem `confirmada`).

    python tools/doerj_contratacoes.py --recarregar-empresas --desde 2019-01-01 --ate 2019-12-31
    ... um ano por vez, até 2026 ...

Só regrava `contratacao_empresa` (não toca instrumentos nem licitações). Uma passada local pelas ~18 mil matérias de 2026
levou ~25 s de CPU (extração dominada); o acervo inteiro (2019-2026) passa de 120 s de CPU por processo na HostGator,
então rode **um ano por vez** (2 a 5 min de relógio cada, com o MySQL). O cron diário já usa o nome limpo (`--carregar --desde`).
A regravação apaga `cnpj_divergente`/`razao_do_cnpj` das linhas da janela: rode `doerj_siga.py --carregar` logo depois
(`conferir_cnpj_texto` os restaura).

## 2. Confirmação independente dos aproximados (`tools/doerj_confirmar_cnpj.py`)

Roda no servidor, depois do SIGA e de `doerj_cnpj_razao.py`:

    python tools/doerj_confirmar_cnpj.py            # simulação
    python tools/doerj_confirmar_cnpj.py --aplicar

'aproximada' passa a 'confirmada' (conta como 'razao' no score e nos vínculos) se (a) um contrato do Diário com esse nome
tem o mesmo processo (só dígitos) de um contrato do SIGA com fornecedor da mesma raiz de CNPJ, ou (b) o texto de alguma
matéria com esse nome traz CNPJ válido da mesma raiz. O critério guarda a prova. `razao`, `siga` e `manual` nunca mudam;
a carga da Receita (`doerj_cnpj_razao.py`) não sobrescreve 'confirmada'; o SIGA (`ligar_cnpj`) pode promovê-la a 'siga'.

Quarta passada (falso positivo #33), por último: se a 1ª publicação do nome no Diário (só instrumentos; licitação não conta) é anterior à abertura da raiz ligada
(`empresa_receita.abertura`), o vínculo é de outra entidade que herdou o nome e o CNPJ sai (`cnpj = NULL`, critério com as
datas). Vale para `razao`, `aproximada`, `confirmada` e `siga` (que o SIGA regrava todo dia, por isso roda depois dele); nunca
para `manual`. Mesmo dia ou abertura desconhecida: não mexe. Nome que começa por "consorcio " fica de fora (o resultado da licitação sai em nome do consórcio antes de ele ter CNPJ).

## 3. Rodada local da Receita só com os nomes que mudaram

Os nomes ficam na chave `nome_normalizado`; a limpeza cria chaves novas e deixa as antigas órfãs (inofensivas).

1. Servidor (depois de `--recarregar-empresas`): `python tools/doerj_cnpj_razao.py --exportar ~/nomes.tsv` — traz só os
   nomes ainda sem CNPJ no texto (nome_normalizado<TAB>nome; sem dado pessoal, só nomes de empresa).
2. Local: `python tools/receita_razao.py C:\projetos\dados-receita-cnpj\2026-10 nomes.tsv saida.csv`. Para reprocessar só os que
   mudaram, filtre o TSV pelos `nome_normalizado` que ainda não estão em `empresa_cnpj_razao`.
3. Servidor, por stdin ou arquivo de pessoa jurídica: `python tools/doerj_cnpj_razao.py saida.csv 2026-10`, depois
   `python tools/doerj_siga.py --carregar` e `python tools/doerj_confirmar_cnpj.py --aplicar`.

Não executado aqui: a lista de nomes só existe no servidor.
