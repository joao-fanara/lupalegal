# Piloto juscraper/TJRJ — decisões por empresa (contexto, fora do score)

**Status:** piloto de 20 empresas executado em 15/12/2026; resultados e decisão em
[juscraper-tjrj-resultados.md](juscraper-tjrj-resultados.md).
**Decisão que depende deste piloto:** se decisões do TJRJ entram na ficha da empresa como contexto — fora do score,
sem tela pública e sem qualquer inferência sobre magistrado.

## 1. Em uma frase

Medir, com 20 empresas, se a busca de jurisprudência do TJRJ devolve decisões em que a empresa aparece e se o
ComunicaCNJ confirma a empresa como parte — e a que custo e risco — antes de decidir se isso vira contexto no painel.

## 2. O que já se sabe

| Fato | Estado | Fonte |
|---|---|---|
| `juscraper` é MIT, ativo (push em 13/12/2026), com testes e documentação por tribunal | verificado | [repositório](https://github.com/jtrecenti/juscraper) |
| Versão estável no PyPI: **0.6.0**, de 30/11/2026; exige Python **≥ 3.11** (o README pede 3.11.5+) | verificado | [PyPI](https://pypi.org/project/juscraper/0.6.0/) |
| No TJRJ, só existe `cjsg`: jurisprudência de 2º grau e decisões monocráticas. `cpopg`/`cposg` não implementados | verificado no código | [client.py](https://github.com/jtrecenti/juscraper/blob/main/src/juscraper/courts/tjrj/client.py) |
| O retorno tem 10 colunas: `cod_documento`, `processo`, `numero_antigo`, `classe`, `tipo_documento`, `orgao_julgador`, `relator`, `data_julgamento`, `data_publicacao`, `ementa` | verificado | [notebook do TJRJ](https://jtrecenti.github.io/juscraper/notebooks/tjrj.html) |
| Não há partes, advogados, CNPJ nem desfecho estruturado; o texto devolvido é a ementa, não o acórdão | verificado no código e no sample | `parse.py` do TJRJ |
| A busca exige `pesquisa`; não existe busca vazia, então não dá para listar todas as decisões de um magistrado | verificado no schema | `schemas.py` do TJRJ |
| Filtros: `ano_inicio`/`ano_fim` (só ano), `origem`, `competencia`, `tipo_acordao`, `tipo_monocratica`, `magistrado_codigo`, `orgao_codigo` | verificado | [API conventions](https://jtrecenti.github.io/juscraper/api-conventions.html) |
| O formulário vai com `chkIntTeor` marcado (busca no inteiro teor), mas o retorno é a ementa | verificado no código | `download.py` do TJRJ |
| O JSON bruto traz `CodMagRel` e `CodOrgJulg` (códigos internos), que o DataFrame público não expõe | verificado no sample | `tests/tjrj/samples/cjsg/xhr_page_01.json` |
| O ComunicaCNJ devolve `destinatarios` (nome e polo A/P) e `destinatarioadvogados`, e acha processo por número | verificado ao vivo em 14/12/2026 | [notebook do ComunicaCNJ](https://jtrecenti.github.io/juscraper/notebooks/comunica_cnj.html) |
| O TJRJ funciona porque o backend **não valida** o reCAPTCHA; isso pode mudar | verificado ao vivo em 14/12/2026 (10 consultas), mas pode mudar | notebook do TJRJ |
| A lib recomenda conexão **residencial no Brasil**; IP de datacenter, CI e exterior podem ser bloqueados | verificado na documentação | [setup](https://jtrecenti.github.io/juscraper/setup.html) |

## 3. Resultados medidos (14/12/2026)

Ambiente: Windows, Python 3.14.4, `juscraper==0.6.0`, conexão residencial; 2024; 1–2 páginas. Nenhum bloqueio.

### 3.1 Calibração (6 consultas, 1 página)

| Termo | TotalDocs | Tempo | Nome na ementa |
|---|---|---|---|
| `LIGHT SERVICOS DE ELETRICIDADE` | 8.298 | 4,0 s | 0/10 |
| `"LIGHT SERVICOS DE ELETRICIDADE"` (com aspas) | 8.123 | 4,5 s | 0/10 |
| `LIGHT` | 10.684 | 4,4 s | 0/10 |
| `TELEMAR NORTE LESTE` | 240 | 4,4 s | 1/10 |
| `"TELEMAR NORTE LESTE"` (com aspas) | 232 | 14,3 s | 1/10 |
| `AMPLA ENERGIA E SERVICOS` | 12.692 | 4,3 s | 1/10 (falso positivo: "ampla defesa") |

Conclusões:

- **Aspas não funcionam como frase exata.** O total quase não muda (`8.298 → 8.123`; `240 → 232`).
- **Nome com palavra comum explode.** `LIGHT` e `AMPLA` são palavras comuns; 8 mil e 12 mil documentos em um ano.
- **A ementa não é prova.** Em `LIGHT`, nenhuma das 10 ementas contém "LIGHT"; a primeira é um caso tributário.
- **`TemPalPesquisada` não ajuda.** Ficou `False` nas 60 linhas dos 6 testes, inclusive nas que contêm o termo.
- **`data_publicacao` veio nula em 100%** das linhas (85/85 no total, incluindo os testes abaixo).

### 3.2 Prova de ponta a ponta (3 fornecedores já citados em docs do projeto)

| Empresa | Decisões | Processos | Parte confirmada | Como |
|---|---|---|---|---|
| HOSPINOVA | 13 | 13 | 1 (7,7%) | `destinatarios`, polo A |
| QUALYBEM | 10 | 10 | 5 (50%) | 4 em `destinatarios` (polo A) + 1 no `texto` |
| BIOHOSP | 1 | 1 | 1 (100%) | `destinatarios`, polo A |

Total: **7 de 24 processos (29%)** com a empresa confirmada como parte; 0 erros em 24 consultas ao ComunicaCNJ.
Nos processos de 1º grau (`.0001`), o ComunicaCNJ costuma ter comunicação; nos de 2º grau (`.0000`), muitas vezes
vem vazio. Onde não há comunicação, o piloto **não infere** o vínculo.

O que isso mostra: o caminho `TJRJ cjsg → número do processo → ComunicaCNJ` funciona e produz prova verificável
(nome + polo) sem abrir o PDF. O que ele **não** mostra: cobertura para todos os processos, e muito menos para os
`.0000`.

### 3.3 Amostra de 20 (15/12/2026)

10 do topo da fila + 10 aleatórias com contrato 2020–2026, exportadas da produção. **107 decisões/processos; 35
partes confirmadas em 5 empresas; 9 sem comunicação; 43 sem confirmação; 20 de nome genérico; 0 erros; 11 empresas
sem documento.** Com a regra de prefixo exato, os homônimos (Verona Hotel × Verona Serviços; Claro S/A × Claro NXT)
saíram; sobrou 1 caso de forma jurídica divergente (LTDA × S/A) para conferir. Detalhes, métricas e decisão em
[juscraper-tjrj-resultados.md](juscraper-tjrj-resultados.md).

## 4. O que isso muda no desenho

1. **A ementa deixa de ser critério.** Ela serve de contexto; a confirmação vem do ComunicaCNJ (partes) ou do PDF.
2. **O ComunicaCNJ entra na fase 1**, não na fase 2.
3. **A amostra tem de evitar nome com palavra comum.** "Light", "Ampla", "Norte", "Comércio" não servem como âncora;
   o ideal é um nome distintivo (ou a razão social completa, mas com pelo menos uma palavra rara).
4. **O filtro de ano aceita intervalo.** Uma consulta por termo com `ano_inicio=2020` e `ano_fim=2026` cobre o
   período (medido: `BIOHOSP`, 5 documentos em uma consulta). Não é preciso uma busca por ano.
5. **A varredura de todas as raízes continua inviável.** O piloto é por empresa, sob demanda.

## 5. Escopo

| Dentro | Fora |
|---|---|
| 20 empresas do painel, 2020–2026 | Varredura de todas as ~14,7 mil raízes |
| TJRJ, 2ª instância (`origem="1"`) | 1º grau, Turma Recursal, Conselho da Magistratura, Alçadas |
| Busca pelo nome (razão social e nome fantasia) | Busca por CNPJ (o TJRJ não tem) |
| Até 2 páginas por consulta (20 documentos) | Baixar todos os resultados de uma busca ampla |
| Confirmação de parte pelo ComunicaCNJ | Score, peso, ranking de magistrado, tela pública |
| Dados brutos e CSV em `tmp/` (fora do git) | Gravar decisão no banco ou no painel |
| Relatório agregado, sem nome de empresa ou de magistrado | Publicar lista de empresas ou de magistrados |

O piloto **não** é um cadastro de magistrados e **não** mede "favorabilidade" de decisão.

## 6. Amostra

20 empresas, em duas metades:

- **10 do topo da fila** (maior score no painel), exportadas da área restrita;
- **10 aleatórias** entre as que têm contrato ativo entre 2020 e 2026.

Critérios de elegibilidade: nome com **pelo menos duas palavras distintivas** (evitar "LTDA", "ME", "COMÉRCIO",
"SERVIÇOS" como única âncora); nome que não seja palavra comum; CNPJ ativo; pelo menos um contrato ou ata entre
2020 e 2026.

Com 20 empresas a margem é grande (ordem de ±20 pontos percentuais). O piloto mede **ordem de grandeza**, não
precisão. Se o resultado ficar perto do critério, a segunda rodada vai a 50 empresas.

A planilha de seleção fica em `tmp/juscraper-tjrj/empresas.csv` (ignorado pelo git) e tem: `empresa_id`, CNPJ raiz,
razão social, nome fantasia, posição na fila, faixa de score, último contrato. **Nenhum nome de empresa entra neste
documento nem no relatório.**

> O banco local disponível hoje é um fixture de teste (`doerj_contratacoes_teste_...`, 11 empresas, a maioria
> fictícia) e não serve para a amostra. A rodada de 20 depende de exportar a lista do painel de produção.

## 7. Preparação e reprodução do Round 0

- Máquina com Python 3.11+ e conexão residencial no Brasil. **Não** rodar no cron da HostGator (Python 3.9, AD-26).
- `py -3.14 -m venv tmp\venv-juscraper` e `pip install juscraper==0.6.0`.
- Registrar versão, data e hash do pacote no cabeçalho do CSV de coleta.
- Pasta de trabalho: `tmp/juscraper-tjrj/` (bruto, CSV, PDFs). Nada disso vai para o git.

Chamada usada:

```python
import juscraper as jus

tjrj = jus.scraper("tjrj")
df = tjrj.cjsg("NOME DA EMPRESA", ano_inicio=2024, ano_fim=2024, origem="1", paginas=2)
bruto = tjrj.cjsg_download("NOME DA EMPRESA", ano_inicio=2024, ano_fim=2024, origem="1", paginas=2)
```

O `cjsg_download` guarda os payloads JSON para auditoria; o `DataFrame` é o que entra na triagem.

## 8. Coleta (rodada de 20)

Para cada empresa, duas variantes: razão social e nome fantasia (quando distintos). Se a variante não tiver ao menos
duas palavras distintivas, usar só a razão social.

- `ano_inicio=2020`, `ano_fim=2026`, `origem="1"`, `paginas=2` (20 documentos por consulta).
- Pausa de 1 s entre páginas (padrão da lib); sem paralelismo.
- 3 erros seguidos: parar a coleta e registrar; não insistir.
- Bloqueio anti-bot ou CAPTCHA: **parar**. O piloto não tenta resolver captcha nem contornar bloqueio.
- Guardar por consulta: termo, variante, `TotalDocs`, páginas pedidas, páginas lidas, horário, erro (se houver).
- Guardar o JSON bruto de cada página e o CSV de saída; hash dos arquivos.

Volume esperado: 20 empresas × 2 variantes = 40 consultas; cada consulta faz formulário + busca + páginas
(≈ 4–5 requisições), então ~160–200 requisições, 10–20 minutos com pausa. O custo real é a revisão humana.

## 9. Triagem e confirmação

Para cada decisão:

1. Deduplicar por `cod_documento` (a paginação pode repetir um item).
2. Para cada processo único, consultar `comunica_cnj.listar_comunicacoes(numero_processo=..., paginas=1)`.
3. Classificar:

| Classe | Critério |
|---|---|
| `D_parte_confirmada` | empresa aparece em `destinatarios` (polo A/P) ou no cabeçalho do `texto` da comunicação |
| `C_mencao` | empresa aparece só no corpo do `texto`, sem polo — não é parte confirmada |
| `B_sem_comunicacao` | processo sem comunicação no ComunicaCNJ — não confirmado (pode ser 2º grau) |
| `E_homonimo` | nome parecido, mas outra empresa (conferir contexto/CNPJ) |

- A ementa do TJRJ entra como **contexto**, nunca como prova.
- Onde `B_sem_comunicacao` e a decisão parecer relevante, abrir o PDF/consulta processual (fora do juscraper) e
  registrar a prova; se não der, fica como não confirmado.
- Revisor confere 20% dos `D` sem ver a classificação do analista; divergência é registrada.
- Se aparecer CPF no texto, mascarar antes de gravar o CSV (regra do projeto, `tools/lgpd.py`).

## 10. Métricas e critérios de decisão

Metas acordadas e resultado do piloto:

| Métrica | O que mede | Medido | Meta | Situação |
|---|---|---|---|---|
| M1 — conclusão | consultas concluídas sem bloqueio/erro | 20/20 | ≥ 90% | passa |
| M2 — confirmação | processos com a empresa confirmada como parte | 35/107 = 32,7% (40,2% sem o nome genérico) | ≥ 30% | passa |
| M3 — precisão | `D` que viram homônimo/terceiro depois da revisão | 34 `D` com a mesma forma jurídica; 1 divergente para conferir; 0 homônimos sob prefixo exato | ≤ 10% | passa com ressalva |
| M4 — valor | empresas com ao menos uma decisão relevante (contrato, sanção, cobrança) que o painel ainda não tem | 5 | ≥ 5 | passa |
| M5 — custo | coleta + revisão | ~1,5 min de coleta + revisão de 35 nomes | ≤ 4 h + ≤ 8 h | passa |

Matriz de decisão:

| Resultado | Decisão |
|---|---|
| M1 falha | parar; testar conexão/ambiente; se persistir, não integrar |
| M2 < 30% | não integrar como vínculo; no máximo "menção não verificada" |
| M3 > 10% | revisar regra de casamento; se persistir, não integrar |
| M4 < 5 | não integrar; valor baixo para o custo |
| Tudo passa | fase 2 (contexto na ficha, fora do score) |

## 11. Riscos e mitigação

| Risco | Mitigação |
|---|---|
| **Falso positivo** (homônimo, terceiro citado, "ampla defesa") | palavra inteira + `destinatarios`/polo + revisão; `C_mencao` nunca vira vínculo; nada entra no score |
| **Cobertura do ComunicaCNJ** (processos `.0000` sem comunicação) | `B_sem_comunicacao` fica como não confirmado; PDF/consulta processual só se necessário |
| **Uso indevido contra magistrado** (ranking, "favorabilidade", pressão) | o piloto não cria perfil de magistrado; o relatório não lista nomes; se o objetivo mudar, parar e reavaliar com apoio jurídico |
| **LGPD / dados pessoais** | só empresa no relatório; CPF mascarado; bruto restrito e apagado no fim |
| **Operacional** (Python 3.9, IP de datacenter, CAPTCHA, ASPX) | ambiente 3.11+ separado, conexão residencial, pausa, parada em bloqueio, versão pinada |
| **Qualidade do dado** (data de publicação nula, ementa truncada, filtro só por ano) | registrar a limitação em cada linha; não inferir data de publicação |
| **Licença** | MIT; preservar o aviso de copyright se código for reaproveitado |
| **Reputacional** | linguagem de indício, nunca culpa; fonte e data em cada linha; revisão humana antes de qualquer uso |

### O que este piloto não faz

- Não afirma que a empresa é parte sem `destinatarios`, PDF ou consulta processual.
- Não afirma que o magistrado favoreceu a empresa.
- Não transforma decisão em pontos, peso ou alerta.
- Não cobre 1º grau de forma sistemática, onde está a maior parte das ações de contrato.
- Não varre todas as empresas; 20 é amostra.

## 12. Entregáveis

1. Este plano.
2. `tmp/juscraper-tjrj/` com bruto, CSV de triagem, PDFs e hashes (fora do git).
3. `docs/indicios/juscraper-tjrj-resultados.md` com: método, M1–M5, distribuição por ano/órgão, exemplos
   anonimizados (`E03`, `R07`), limitações e o que não foi possível medir.
4. Memorando de decisão: integrar (fase 2) ou encerrar, com a conta feita.

O relatório de resultados não cita nome de empresa nem de magistrado; o mapa `E03 → empresa` e `R07 → relator` fica
só no `tmp/` restrito.

## 13. Cronograma

| Dia | O quê |
|---|---|
| 1 | Ambiente, amostra, Round 0 e ajuste da consulta — **feito em 14/12/2026** |
| 2 | Coleta das 20 empresas — **feito em 15/12/2026** |
| 3 | Triagem + confirmação no ComunicaCNJ — **feito em 15/12/2026** |
| 4 | Revisão dos `D` e consolidação — **feita em 15/12/2026** |
| 5 | Relatório e decisão — **feito em 15/12/2026** |

Esforço: 1 analista por 3–4 dias e 1 revisor por 1 dia.

## 14. Se o piloto passar (fase 2, fora do escopo deste plano)

- Migração `tjrj_consulta` e `tjrj_decisao`, espelhando `tcerj_consulta`/`tcerj_voto`, **fora do score**.
- `tools/doerj_tjrj.py` sob demanda (ou cron, só se a conexão do servidor funcionar), com pausa e limite de páginas.
- Bloco "decisões no TJRJ (contexto)" na ficha, com fonte, data, trecho e "não é prova de irregularidade".
- Se virar tela: atualizar o manual do painel no mesmo commit e rodar os testes do manual.
- Atualizar `ARCHITECTURE.md`, `REQUIREMENTS.md` e `STEPS.md` com o que foi medido — não com o que se pretendia.

## 15. Perguntas abertas

1. ~~Aspas funcionam como frase exata?~~ **Não** (8.298 → 8.123; 240 → 232).
2. A stopword list do portal corta palavras do nome? **Não medido**; o volume sugere que palavras comuns contam.
3. ~~`TemPalPesquisada` indica o termo na ementa?~~ **Não** (False nas 60 linhas, inclusive com o termo).
4. ~~`data_publicacao` é sempre nula?~~ **Sim, nas 85 linhas medidas.**
5. Dá para baixar o inteiro teor pelo `ArqGed` sem adapter novo? **Não testado.**
6. A conexão residencial passa sem bloqueio? **Sim, nas 10 consultas**; a HostGator não foi testada.
7. Quantos documentos um nome típico devolve? **Varia de 1 a 12.692**; nome comum explode.
8. O filtro `magistrado_codigo` funciona sem `pesquisa`? **Não** (o schema exige `pesquisa`).

## 16. Referências

- [juscraper — repositório](https://github.com/jtrecenti/juscraper) e [PyPI 0.6.0](https://pypi.org/project/juscraper/0.6.0/).
- [Notebook do TJRJ](https://jtrecenti.github.io/juscraper/notebooks/tjrj.html) — colunas e exemplo.
- [API conventions](https://jtrecenti.github.io/juscraper/api-conventions.html) — filtros, paginação, `relator`.
- [Setup e onde rodar](https://jtrecenti.github.io/juscraper/setup.html) — conexão residencial e portais bloqueados.
- [Notebook do ComunicaCNJ](https://jtrecenti.github.io/juscraper/notebooks/comunica_cnj.html) — partes e advogados.
- [ARCHITECTURE.md](../../ARCHITECTURE.md) — AD-26 (Python 3.9 no cron) e AD-TCE (padrão de fonte fora do score).
- [falsos-positivos.md](../falsos-positivos.md) — indício para verificação, nunca culpa.
- [fontes.md](fontes.md) — fontes já conferidas e o veredito do CNJ.
- [tools/doerj_tcerj.py](../../tools/doerj_tcerj.py) — modelo de coleta em lote fora do score.

