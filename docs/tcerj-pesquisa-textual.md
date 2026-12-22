# Pesquisa Textual do TCE-RJ: como funciona. Verificado em 11/12/2026, baixando PDF de verdade

Fonte candidata de gabaritos para a bateria de triagem (casos apurados por outro órgão de controle, não só a CGE-RJ).

## Os três endereços

| # | Endereço | O que faz |
|---|---|---|
| 1 | `www.tcerj.tc.br/consulta-processo/PesquisaTextual/` | casca; a busca está num iframe para o passo 2 |
| 2 | `www.tcerj.tc.br/pesquisa-textual/app` | aplicação Angular; sem JS não há busca |
| 3 | `POST www.tcerj.tc.br/liana-pesquisa-externo/api/pesquisatextual/pagina/{p}/tamanhoPagina/{n}` | a API, JSON, sem login |

Corpo mínimo que funcionou (campos do objeto `pesquisa` do bundle `10-es2015.*.js`):

```json
{"comTodasAsPalavras":"Empresa P","naturezas":[],"naturezasExcluidas":[],
 "bases":{"votos":true,"acordaos":true,"dadosCadastrais":false,"infobase":false,"eTCERJ":false,"oficios":false,
          "registros":false,"anexos":false,"certidoes":false,"diariosOficiais":false,"digitalizacoes":false,
          "termos":false,"transformados":false,"condenacoes":false,"atas":false},
 "baseComplementar":1,"retornaTextoDocumento":false,"pagina":1,"quantidadePorPagina":50}
```

Cada resultado é um processo (`numero`, `dv`, `ano`, `titulo` com a natureza, `orgao`) com a lista de documentos que casaram
(`categoria` VOTO/ACÓRDÃO/eTCERJ, `guidDocumento`, `dataDocumento`, `observacaoDocumento` com sessão e relator, trecho com `<mark>`).

PDF, sem login: `GET www.tcerj.tc.br/documento-webapi-externo/api/documento/processo/{numero}/{dv}/{ano}/indentificador/{guid}`
(sic, "indentificador"). Testado: 200, `application/pdf`, começa com `%PDF`, 853.376 bytes, voto do processo 112.728-7/24.

## Armadilhas, testadas

- **400 é "nada encontrado", não falha**: `{"code":400,"message":"Sua pesquisa não retornou resultados."}`. Tratar pelo corpo.
- **A base certa é a de votos.** Só com `acordaos`, "Empresa P" dá 18 processos e **não** traz o 112.728-7/24:
  o nome da empresa está no voto, não na folha do acórdão. Com `votos` + `acordaos`: 122 processos, o caso aparece.
  "Empresa Q" só com acórdãos: 400; com votos: 2 processos (112.728-7/24 e 100.644-5/22, SEPM, 7 votos de 2023 a 2026).
- **A base eTCERJ traz documentos dos autos com dado pessoal** (aposentadorias: nome, CTPS, vínculos). Não usar para coleta.
- Busca por nome casa menção, não condenação: dos 122 da Metropolitana, a maioria é termo aditivo e contrato antigo.
  Gabarito exige ler o voto (cautelar, determinação, multa) e anotar a natureza da decisão.
- **Paginação funciona** (verificado em 11/12): `pagina` 1 a 4 com 50 por página trouxe os 198 de um total de 198.

## Uso no projeto

`tools/doerj_tcerj.py` (migração 055, etapa do cron diário) consulta a base de votos pela **raiz do CNPJ formatada**, uma chamada por empresa
(verificado em 11/12/2026: "04.216.957" achou o voto, que traz filiais; "90000009000195", sem pontuação, dá 400). Com `retornaTextoDocumento`
a resposta traz o trecho no campo `texto`; o CNPJ vem como `<mark>00.000.000</mark>/0001-00`. Só VOTO e ACÓRDÃO entram, só se a raiz aparece no trecho; a
ficha da empresa no painel mostra o resultado, fora do score. Cada fase do processo repete a qualificação da empresa em voto novo
(medido: 33 votos, 19 trechos distintos, 10 processos numa raiz), então fica um por processo e trecho, o mais recente. Ver ARCHITECTURE.md (decisão AD-TCE).

## Não verificado

- Limite de requisições (2 s entre chamadas, ~30 chamadas seguidas, sem bloqueio; limite real não medido). `quantidadePaginas` não é confiável (veio 1 com 18 resultados); usar `quantidadeTotal`.
- Filtros por natureza, data de sessão e órgão (campos existem no objeto; não testados).
- Página "Publicações - Orientação aos Gestores": manuais e notas técnicas. Serve a tipologia e fundamento, não traz casos.
