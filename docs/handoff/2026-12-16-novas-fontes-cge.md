# Passagem: novas fontes a partir do artigo da CGE-RJ (16/12/2026)

Documento de passagem entre sessões (Claude Code → Codex). Ler junto com [AGENTS.md](../../AGENTS.md),
[docs/falsos-positivos.md](../falsos-positivos.md) e a skill UFFdevPatterns. **Nada foi implementado nem
commitado**: este arquivo é a única mudança no checkout.

## 1. A tarefa

O usuário pediu a **especificação** (ainda não a implementação) de fontes que o Lupalegal não tem, tiradas do
artigo abaixo. A entrega esperada é:

1. terminar a verificação das fontes no site real (seção 4), com URL, formato, tamanho e colunas conferidos;
2. escrever a especificação para o agente `programador` (coletor, migração, ligação com a raiz do CNPJ,
   uso na ficha e no score, testes) — modelo: as seções AD-BEN-* de `ARCHITECTURE.md`;
3. registrar em `REQUIREMENTS.md`, `ARCHITECTURE.md` (como desejado, não implementado) e `STEPS.md`;
4. levar ao usuário as decisões da seção 6 antes de fechar pesos.

## 2. O artigo (fonte da ideia)

Moraes, L. F. M. de M.; Cavalcante, T. A. de A. *Grafos de conhecimento e IA generativa no controle interno
estadual*. Revista da CGU, v. 18, n. 34, 2026, p. 313–324. DOI 10.36428/revistadacgu.v18i34.1074.
PDF: `https://revista.cgu.gov.br/Revista_da_CGU/pt_BR/article/download/1074/599/6229` (extrair com
`pdftotext -enc UTF-8`). Não copiar o texto para o repositório.

É a **CGE-RJ**, mesmo estado e mesmas bases. Pontos que importam aqui (números deles, não conferidos por nós):

- Neo4j com 161,7 mi de nós; bases: Receita, SIGA-RJ, TSE candidaturas 2018–2024, pessoal do Executivo
  estadual (~0,32 mi), dívida ativa estadual PGE-RJ (PDF mensal, 6.505 devedores), Portal da Transparência
  (CEIS, CNEP, CEPIM, leniência, PEP), PGFN, TCU inidôneos, PNCP, SEI-RJ.
- 17 indicadores de regra fixa, escore = soma dos pesos (máx. 100; 40–69 médio, ≥70 alto); pesos "heurísticos e
  não validados". Os que nos faltam: RF-004 sócio candidato (11), RF-005 sócio candidato **e** contratado (15),
  RF-007 leniência (10), RF-008 dívida ativa da União ≥ R$ 1 mi ou ≥ 5 inscrições (10), RF-009 inidôneo TCU (14),
  RF-013 PEP no quadro societário (7), RF-017 dívida ativa estadual (12).
- **Lição de casamento de pessoa física:** CPF público vem mascarado (6 dígitos centrais). Depois de um falso
  vínculo em que só o primeiro nome batia, passaram a exigir os 6 dígitos **e** primeiro e último nome; nunca
  ligam só por nome. Vínculo por chave parcial é hipótese (homonímia).
- RF-005 não usa partido, doação nem parentesco; recomendam **não carregar** partido e cor/raça (dado sensível,
  LGPD art. 5º, II; art. 6º, IX).
- IN AGE nº 57, de 22/10/2026: alertas preventivos viram tema relevante das UCI em 2027.

## 3. O que já existe no código (verificado nesta sessão)

- Score em `app/Empresas.php`, `Empresas::PESOS` (linha ~1148). Sanções: `sancao_vigente` 30,
  `condenada_lei_12846` 25, `sancao_outro_ente` 15, `sancao_anterior` 10, `socio_sancionado` 20.
- CEIS/CNEP: `tools/doerj_cgu.py` (carga em lote por `download-de-dados/{base}/AAAAMMDD`, migração 041,
  `mascarar_cpf()` grava só `***456789**`) e `tools/doerj_ceis.py` (API com `chave-api-dados`, chave em
  `CEIS_API_KEY`/`.env`, nunca no repositório). **Os coletores novos do Portal da Transparência devem copiar o
  padrão do `doerj_cgu.py`.**
- TSE: só doações (`tools/tse_doacoes.py`, desenho em `docs/doacoes-eleitorais.md`). Candidaturas: nada.
- Dívida ativa (PGE-RJ ou PGFN), CEPIM, leniência como fonte, PEP, TCU inidôneos: não achei nada no código.
- **Lacuna grave, achada nesta sessão:** `servidor_mesmo` (25) e `servidor` (12) comparam **só o nome**
  (`Empresas::servidoresEmpresas()`, ~linha 1033): o servidor vem das nomeações do Diário, que não têm CPF.
  O painel mostra quantos CPFs mascarados diferentes têm o nome, mas o fator soma pontos sem CPF. É o falso
  vínculo que a CGE-RJ corrigiu. Uma base de pessoal com CPF mascarado (portal de transparência do Estado)
  permitiria a regra "6 dígitos + primeiro e último nome". Tratar como prioridade e ler
  `docs/falsos-positivos.md` antes de propor mudança.
- Próxima migração livre: **070** (`backend/db/069-orgao-historico.sql` é a última).

## 4. Verificação das fontes no site real

Conferido em 16/12/2026 por `curl -I` (cabeçalho, sem baixar o arquivo). "200 não é sucesso" vale aqui:
conferir zip e colunas antes de afirmar.

| Fonte | URL testada | Resultado | Falta |
|---|---|---|---|
| TSE candidaturas | `https://cdn.tse.jus.br/estatistica/sead/odsele/consulta_cand/consulta_cand_2024.zip` | 200, zip, 78,7 MB | baixar e conferir colunas (CPF vem completo ou mascarado? partido e cor/raça a descartar) |
| TSE candidaturas | idem `_2022.zip` | 200, zip, **5,0 MB** (pequeno demais para eleição geral, conferir) | idem; 2018 e 2026 não testados |
| TSE (caminho errado) | `.../estatistica/sense/consulta_cand/...` | 404 | o certo é `sead/odsele` |
| CEPIM | `portaldatransparencia.gov.br/download-de-dados/cepim/20261215` | 200, zip (redireciona para `dadosabertos-download.cgu.gov.br/.../cepim/20261215_CEPIM.zip`) | colunas; CEPIM é de entidade sem fins lucrativos, ver se cabe |
| Acordos de leniência | `.../download-de-dados/acordos-leniencia/20261215` | **403** | descobrir a data/periodicidade válida (o 403 também ocorre antes do arquivo do dia sair) |
| PEP | `.../download-de-dados/pep/202611` | **403** | idem; talvez outra periodicidade/formato de data |
| PGFN | `https://dadosabertos.pgfn.gov.br/` | 200, HTML | achar o arquivo de dívida ativa (trimestral, grande), tamanho e colunas |
| TCU inidôneos | `https://contas.tcu.gov.br/ords/condenacao/consulta/inidoneos` | 200, sem `Content-Type` | ver o formato da resposta e se há CNPJ |
| PGE-RJ dívida ativa | — | não testado | achar a lista pública em PDF; extração de PDF |
| Pessoal do Executivo RJ | — | não testado | achar o portal, confirmar se traz CPF mascarado e lotação |

## 5. Desenho que vinha se formando (proposta, não decidido)

- Um coletor por fonte em `tools/`, no contrato dos existentes: `--autoteste`, conexão por
  `doerj_prazos.ligar()`, carga que marca `presente = 0` no que não veio, conferência de conteúdo antes de gravar,
  CPF só mascarado, sem dado sensível do TSE.
- Ligação pela raiz de 8 dígitos (pessoa jurídica) e por CPF mascarado + primeiro e último nome (pessoa física,
  contra `empresa_socio.cpf_mascarado`/`nome_normalizado`).
- Primeiro na ficha como contexto; entrada no score só depois da conferência do topo da fila em produção (regra do
  AGENTS.md), atualizando `docs/manual-painel.md` no mesmo commit.
- Sem Neo4j: o MySQL atual e a base local da Receita bastam.

## 6. Decisões que são do usuário

1. Ordem: sugiro começar pelo **casamento sócio × servidor com CPF mascarado** (corrige um risco de falso
   positivo existente), depois candidaturas TSE e dívida ativa estadual, depois o resto.
2. Pesos dos fatores novos (os da CGE-RJ são só referência e não foram validados por ela).
3. Se candidatura de sócio sem contrato (RF-004) entra, ou só candidatura **e** contrato (RF-005).
4. Se CEPIM entra (o Lupalegal já lê fundações e associações privadas).
