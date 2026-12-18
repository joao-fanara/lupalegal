# CADIM da ALERJ como fonte de sanções

**Data:** 18/12/2026. **Estado:** especificado. Requisitos RF-CAD-1 a RF-CAD-6 em `REQUIREMENTS.md` (substitui o RF-EMD-8).

## O que foi verificado (18/12/2026, curl local, sem login)

Página: `https://transparencia.alerj.rj.gov.br/licitacoes/empresas-sancionadas` — HTML renderizado no servidor (Laravel), sem JSON.

- **Paginação quebrada no site.** A página 1 traz 20 registros; `?empresas=2` em diante devolve **200 com o aviso "Não foi possível
  consultar o CADIM neste momento"**, em todas as tentativas (5 seguidas, com intervalo). 200 não é sucesso.
- **O filtro por tipo funciona.** `?sancao=<valor>` com os 11 valores do `<select id="sanction-type" name="sancao">` (hoje 1 a 11) devolve
  cada tipo na página 1. Soma: 48 registros, o maior tipo com 19 (abaixo dos 20 por página). Nenhum tipo teve link para a página 2.
- **Cada registro** é um `<article ... aria-labelledby="sanctioned-company-<id>">` com, em ordem: tipo da sanção (`<p>`), nome (`<h3>`),
  documento (`<p>`, sempre rotulado "CNPJ"), situação (`<span>`: "Vigente" ou "Encerrada") e um `<dl>` com `Processo`, `Início da vigência`
  e `Fim da vigência` (dd/mm/aaaa).
- **O rótulo "CNPJ" mente.** 26 dos 48 registros trazem **CPF de pessoa física** (formato `###.###.###-##`), apesar de a página dizer que só
  mostra pessoa jurídica. 22 são CNPJ (todos com dígito verificador válido), 11 vigentes, 21 raízes distintas.
- Medido na base de produção (18/12/2026), as 21 raízes: 7 têm contrato no SIGA (R$ 173,6 mi; 3 com contrato desde 2021, o último em
  06/2026); 5 já estão no CEIS/CNEP e 6 nas sanções do SIGA; 10 têm cadastro da Receita; nenhuma recebeu emenda.

## Desenho

Leitura pura: **não entra em fator, peso, score, padrão, rede, sócio sancionado nem teste retroativo.** Fica para depois (seção "Depois").

### 1. Migração `077-alerj-sancao.sql` (e `instalar.sql` regenerado)

```sql
CREATE TABLE IF NOT EXISTS alerj_sancao (
  id_alerj INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'número do registro na página (sanctioned-company-<id>)',
  cnpj CHAR(14) NOT NULL COMMENT 'só pessoa jurídica com DV válido; CPF nunca é gravado',
  nome VARCHAR(300) NOT NULL,
  tipo VARCHAR(200) NOT NULL COMMENT 'rótulo do tipo de sanção, como a ALERJ escreve',
  situacao VARCHAR(20) DEFAULT NULL COMMENT 'Vigente ou Encerrada, como a página mostra no dia da carga',
  processo VARCHAR(60) DEFAULT NULL,
  inicio DATE DEFAULT NULL, fim DATE DEFAULT NULL,
  KEY ix_alerj_sancao_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Coletor `tools/doerj_alerj_cadim.py --carregar [--arquivos PASTA]`

- Molde de `tools/doerj_alerj_emendas.py` (só stdlib, `ligar()`, `cnpj_valido`, timeout 120 s, User-Agent genérico, sai 0 na falha).
- Baixa a página sem filtro e lê os valores do `<select name="sancao">`. Para cada valor, baixa `?sancao=<valor>` com 2 s de pausa entre
  pedidos. Se a página do tipo tiver 20 registros ou um link `empresas=2`, tenta as páginas seguintes do mesmo tipo
  (`?sancao=<v>&empresas=<n>`) até uma sem registros novos.
- **Recusa a carga inteira** (mantém a tabela como está e imprime o motivo) se qualquer página: não for HTML do portal (sem o
  `<select name="sancao">`), trouxer o aviso "Não foi possível consultar", ou tiver registro sem nome, documento ou tipo. Recusa também
  se o total de registros lidos (PJ + PF) for menor que 30 ou menor que 80% do total da carga anterior (guardado em `siga_extracao.linhas`
  como total lido, não como gravado — ver abaixo).
- Documento: só dígitos. **14 dígitos com DV válido** → grava. **11 dígitos, ou formato `###.###.###-##`** → pessoa física: descarta o
  registro inteiro, sem gravar, sem imprimir nome nem documento; só conta. Qualquer outro → descarta e conta como inválido.
- Datas dd/mm/aaaa → AAAA-MM-DD; data ilegível → NULL.
- Troca a tabela inteira numa transação (`DELETE` + `INSERT`); `REPLACE INTO siga_extracao` com `('ALERJ-CADIM', <hoje>, <total lido>,
  <agora>)`. Imprime `{'lidos', 'pj', 'pf_descartados', 'invalidos', 'tipos'}`.
- `--arquivos PASTA`: lê `pagina.html` (sem filtro) e `tipo-<valor>.html` (e `tipo-<valor>-p<n>.html`), para teste e carga local.

### 3. Cron

`tools/doerj_cron.py`: passo `("doerj_alerj_cadim.py", ["--carregar"])` logo depois do `doerj_alerj_emendas.py`, comentário no padrão.

### 4. Leitura no app

- `Sancionados::cadim(string $filtro = 'todos', int $limite = 300)`: empresas com registro no CADIM **e** contrato no SIGA
  (`Empresas::sigaValido('s.')`), uma linha por CNPJ, como `Sancionados::lista`: nome, valor e nº de contratos, órgãos, sanções
  (tipo, situação, processo, início, fim, `alcanca`), `posterior` (contrato assinado depois do início de uma sanção que alcança o Estado e
  ainda vigente na data da assinatura). Filtros `todos`, `alcanca`, `posterior`. Resumo com o total do CADIM (PJ) e a data da carga.
- **Alcance pelo tipo:** `alcanca` = o tipo casa `/inidon|proibi/i` (inidoneidade e proibição de contratar o Poder Público). Suspensão
  (Lei 8.666, art. 87, III), advertência e multa: não alcança, com a explicação de que a suspensão vale para o órgão que puniu.
- Vigente: `fim >= hoje`; sem fim, a `situacao` "Vigente".
- `Empresas` não muda. A ficha lê `alerj_sancao` por raiz numa função nova de `Sancionados` (`cadimPorRaiz`).
- `Emendas::lista`: a coluna e o filtro "sanção" passam a considerar também o CADIM.
- Tabela ausente (antes da 077): tudo devolve vazio, sem quebrar.

### 5. Painel (área restrita)

- `/painel/sancionados`: seção nova "CADIM da ALERJ" depois da federal, com os filtros como `<a href>` e o aviso: "Sanções do Cadastro
  de Inadimplentes da ALERJ, publicado no portal de transparência da Assembleia, lido em <data>. Só pessoa jurídica: a página da ALERJ
  também traz pessoas físicas, que o Lupa não guarda. Suspensão vale para o órgão que puniu; inidoneidade e proibição de contratar
  alcançam o Estado. Fora do score." Lista vazia diz por quê.
- Ficha da empresa, etapa 03 (fontes), junto das sanções: bloco "CADIM da ALERJ" só quando há registro, com tipo, situação, processo,
  vigência, alcance e link para a página da ALERJ.
- Manual do painel: seção no capítulo das sanções (ou 33, das fontes da ALERJ), com o aviso; regerar o HTML. Catálogo de fluxos e
  auditoria como nas emendas.

### 6. Provas

- `tests/test_alerj_cadim.py` com fixtures HTML **fictícias** em `tests/fixtures/alerj-cadim/` (marcação igual à do site, nomes e
  documentos inventados): lê os campos; o registro com CPF some e o CPF não aparece em nada gravado nem impresso (verificar a saída
  capturada); DV errado descartado; página com o aviso de erro recusa a carga inteira; página sem o `<select>` recusa; total abaixo de
  30 ou de 80% do anterior recusa; tipo com 20 registros busca a página 2; carga no banco de teste troca a tabela e grava `siga_extracao`.
- `tests/provar_sancionados.php` (novo) ou extensão de prova existente: `cadim` cruza com o SIGA, `alcanca` pelo tipo, `posterior` só com
  sanção que alcança e vigente na assinatura, contrato cancelado fora, tabela ausente não quebra; `Emendas` filtro sanção com CADIM.
- `tests/provar_painel_http.php`: seção na `/painel/sancionados` e bloco na ficha; 403 sem sessão.

### Aceite

Testes verdes. Em produção: 077 aplicada, carga com 48 lidos, 22 PJ, 26 PF descartados (ou o número do dia, coerente), seção com as
empresas com contrato no SIGA (7 raízes medidas), nenhum CPF na tabela (`SELECT COUNT(*) FROM alerj_sancao WHERE LENGTH(cnpj) <> 14`).

## RF-CAD-7: CADIM nos fatores de sanção — especificado em 18/12/2026

### Medição (produção, 18/12/2026, antes de mudar)

- Tipos das 22 PJ: nenhuma suspensão vigente (as 10 suspensões estão encerradas); vigentes: 7 inidoneidades ou proibições e 3 advertências.
- Empresa: das 21 raízes, 4 estão no universo do score (3.039 itens), e as 4 **já têm** fator de sanção por outra fonte. Mudança: nenhuma.
- Contrato: 6 contratos do SIGA de 2013–2014 (2 raízes, R$ 1,9 mi) foram assinados durante uma **suspensão** da ALERJ, sem sanção do SIGA
  ou da CGU que os cubra. Nenhum contrato foi assinado durante inidoneidade ou proibição do CADIM.

### Decisão do usuário (18/12/2026)

Suspensão aplicada pela ALERJ (Lei 8.666, art. 87, III) **não** impede contrato com o Executivo: vale para o órgão que puniu (leitura do TCU),
e a ALERJ é outro Poder. Só inidoneidade e proibição de contratar o Poder Público alcançam o Estado. Mesmo critério de
`Sancionados::cadimAlcanca` (`/inidon|proibi/i`), já publicado. Efeito hoje: nenhum score muda; o CADIM passa a valer para casos novos.

### Regras (todas em `app/Empresas.php`)

1. `riscos()`, fatores da empresa: registro do CADIM que alcança e está vigente → `sancao_vigente`; qualquer outro (alcança e encerrado,
   suspensão, advertência, multa, vigente ou não) → `sancao_anterior`. Texto: tipo, "em <início>", "(ALERJ, CADIM)". Datas pelo
   `datasSancao`. Um mesmo fator por raiz, como hoje (`$marcar` não sobrescreve).
2. Vigência: com fim, `fim >= hoje` (ou `>= corte`); sem fim, a `situacao` "Vigente" (foto do dia da carga; no corte, a mesma regra que
   `sancaoVigente` aplica ao status do SIGA). No corte, só registro com `inicio <= T` (`self::ate('inicio')`).
3. Contrato (`$sancoes` dos riscos por contrato, origem de `sancionada_na_assinatura` e de `sancao_assinatura`): entram só os registros
   que alcançam (`/inidon|proibi/i`), com `fonte` "ALERJ (CADIM)", `orgao` "ALERJ", `inicio`, `fim`; sem fim, só se a situação é "Vigente"
   (a mesma regra do SIGA na linha "Sem data final, só a que está vigente hoje").
4. `vinculosInterno`, `$sancionadas` (origem de `sucede_sancionada`): todo registro do CADIM conta, como as outras fontes.
5. `sancoesDe($raiz)`: inclui o CADIM no formato comum (`fonte` "ALERJ (CADIM)", `tipo`, `orgao` "ALERJ", `efetivacao` = `inicio`,
   `inicio`, `fim`, `processo`, `status` = situação, `vigente`, `motivo` com o alcance em palavras). A ficha passa a mostrar o CADIM na lista
   de sanções da etapa 03; **o bloco separado "CADIM da ALERJ" sai da ficha** (uma lista só). `alertasSancao` e o par de sucessão passam a
   ver o CADIM por aqui.
6. `raizesSancionadas` (selo): registro do CADIM vigente, pela regra 2.
7. Rótulos de fonte dos fatores (`sancao_vigente`, `sancao_anterior`, `sucede_sancionada`, `sancionada_na_assinatura`): acrescentar
   "ALERJ (CADIM)" à lista de fontes.
8. `versaoRiscos()`: nova marca `cadim-1` com comentário (muda o resultado sem mudar os dados).
9. Tabela `alerj_sancao` ausente: cada consulta tolera (42S02) e segue sem o CADIM, como em `Sancionados`.

Fora desta etapa: `socio_sancionado` (o CADIM não guarda CPF), `tools/lances_pares.php`, `tools/extrair_ocorrencias_r2.php`. O teste
retroativo pega o CADIM sozinho, pelo corte de `riscos()`.

### Textos

- `Sancionados::cadimAviso`: trocar "Fora do score." por "No score: inidoneidade e proibição vigentes contam como sanção vigente; as demais,
  como sanção anterior. Suspensão aplicada pela ALERJ não impede contrato com o Executivo."
- Manual (seção do CADIM e tabela dos fatores) e catálogo de fluxos (CAD-*, regras dos fatores de sanção) com a regra acima.

### Provas

- `tests/provar_contratacoes.php` (ou a prova que já cobre os fatores de sanção): raiz com inidoneidade vigente do CADIM ganha
  `sancao_vigente`; com suspensão vigente, `sancao_anterior` e não `sancao_vigente`; contrato assinado durante inidoneidade do CADIM ganha
  `sancionada_na_assinatura`, durante suspensão não ganha; no corte, registro com início depois de T não conta; tabela ausente não quebra;
  `sancoesDe` traz o CADIM com a fonte; o selo acende com o vigente.
- `tests/provar_painel_http.php`: a ficha mostra o CADIM na lista de sanções e não tem mais o bloco separado.

### Aceite

Testes verdes. Em produção, depois de recalcular os caches de riscos: nenhum score de empresa ou contrato muda (medido acima); a ficha
das 7 empresas do CADIM com contrato mostra o registro na lista de sanções.

## Depois (P2)

- Avisar a ALERJ, pelo canal da LAI, de que a página mostra CPF sob o rótulo "CNPJ" e de que a paginação falha.
