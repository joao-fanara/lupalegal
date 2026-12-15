# Resultados do piloto juscraper/TJRJ — 20 empresas (15/12/2026)

**Status:** executado. **Plano:** [juscraper-tjrj-piloto.md](juscraper-tjrj-piloto.md).
**Decisão:** aprovado para a fase 2 como **contexto da ficha**, fora do score, sem tela pública e sem ranking de
magistrado.

## 1. Método

- **Amostra:** 20 empresas, 10 do topo da fila (`E01`–`E10`) e 10 aleatórias com contrato entre 2020 e 2026
  (`E11`–`E20`), exportadas da produção em 15/12/2026. Os nomes, CNPJs e o mapa `E01`–`E20` ficam no CSV de
  trabalho em `tmp/` e não aparecem neste relatório.
- **TJRJ:** `juscraper` 0.6.0, `cjsg` com `ano_inicio=2020`, `ano_fim=2026`, `origem="1"`, 2 páginas (20 documentos
  no máximo). Nenhuma consulta com erro.
- **Partes:** para cada processo único, `comunica_cnj.listar_comunicacoes(numero_processo=..., paginas=1)`.
- **Casamento:** nome completo normalizado (sem acento, pontuação, `LTDA`/`S/A` e `EM RECUPERAÇÃO JUDICIAL`), com
  prefixo exato; não basta uma palavra em comum. A ementa do TJRJ **não** foi usada como prova.
- **Classes:** `D_parte_confirmada` (empresa em `destinatarios`), `C_mencao` (só no corpo do texto), `B_sem_comunicacao`
  (processo sem comunicação), `B_sem_confirmacao` (há comunicação, mas o nome não casou) e `E_nome_generico` (nome sem
  token distintivo; não classificável).

## 2. Resultados

| ID | Origem | Docs | Processos | Parte confirmada | Sem comunicação | Sem confirmação | Nome genérico |
|---|---|---:|---:|---:|---:|---:|---:|
| E01 | fila_topo | 20 | 20 | 0 | 0 | 0 | 20 |
| E02 | fila_topo | 0 | 0 | 0 | 0 | 0 | 0 |
| E03 | fila_topo | 4 | 4 | 4 | 0 | 0 | 0 |
| E04 | fila_topo | 2 | 2 | 0 | 1 | 1 | 0 |
| E05 | fila_topo | 17 | 17 | 13 | 0 | 4 | 0 |
| E06 | fila_topo | 17 | 17 | 0 | 5 | 12 | 0 |
| E07 | fila_topo | 0 | 0 | 0 | 0 | 0 | 0 |
| E08 | fila_topo | 0 | 0 | 0 | 0 | 0 | 0 |
| E09 | fila_topo | 19 | 19 | 0 | 0 | 19 | 0 |
| E10 | fila_topo | 0 | 0 | 0 | 0 | 0 | 0 |
| E11 | contrato_aleatorio | 19 | 19 | 13 | 2 | 4 | 0 |
| E12 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E13 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E14 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E15 | contrato_aleatorio | 7 | 7 | 4 | 1 | 2 | 0 |
| E16 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E17 | contrato_aleatorio | 2 | 2 | 1 | 0 | 1 | 0 |
| E18 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E19 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |
| E20 | contrato_aleatorio | 0 | 0 | 0 | 0 | 0 | 0 |

**Totais:** 107 decisões/processos; 35 `D`; 9 sem comunicação; 43 sem confirmação; 20 de nome genérico; 0 erros.
**11 empresas sem nenhum documento**; **9 com documento**; **5 com parte confirmada** (`E03`, `E05`, `E11`, `E15`,
`E17`).

## 3. Métricas do plano

| Métrica | Medido | Meta | Situação |
|---|---|---|---|
| M1 — conclusão | 20/20 consultas sem erro | ≥ 90% | passa |
| M2 — confirmação | 35/107 = 32,7% (35/87 = 40,2% sem `E01`) | ≥ 30% | passa |
| M3 — precisão | 35 `D`; 34 com a mesma forma jurídica; 1 divergente (E11, LTDA × S/A) para conferir; 0 homônimos sob prefixo exato | ≤ 10% | passa com ressalva |
| M4 — valor | 5 empresas com parte confirmada | ≥ 5 | passa |
| M5 — custo | cerca de 1,5 min de coleta e revisão de 35 nomes | ≤ 4 h + 8 h | passa |

## 4. O que o piloto mostrou

1. **A ementa não se sustenta como prova.** A confirmação de parte veio do ComunicaCNJ; a ementa só dá contexto.
2. **O ComunicaCNJ é a camada de partes.** Funciona para processos com comunicação de 1º grau (`.0001`); processos
   de 2º grau (`.0000`) muitas vezes vêm vazios.
3. **Buscar pelo nome completo tem cobertura baixa:** 11 de 20 empresas não devolveram nada. Uma segunda consulta
   com o token distintivo da empresa pode aumentar a cobertura, mas aumenta o ruído; fica para a fase 2.
4. **Nome genérico é caso à parte.** O `E01` (só iniciais e sobrenome) devolveu 3.601 documentos em 2020–2026 e 20
   linhas não classificáveis; esse tipo de nome deve ficar fora de qualquer busca automática.
5. **Forma jurídica e nome truncado exigem conferência.** O casamento por prefixo exato removeu homônimos (por
   exemplo, Verona Hotel × Verona Serviços; Claro S/A × Claro NXT), mas ainda há um caso de LTDA × S/A e um nome
   truncado no ComunicaCNJ. Esses casos vão para CNPJ/PDF, não para "confirmado".
6. **Não é um retrato da população.** São 20 empresas, 10 do topo e 10 aleatórias; a margem é grande e o resultado
   não estima a taxa geral do painel.

## 5. Decisão e próximos passos

- **Fase 2 aprovada como contexto da ficha:** bloco "decisões no TJRJ", restrito, com fonte, data, processo, relator
  e a ressalva de que é contexto, não prova de irregularidade; nada entra no score.
- **Não aprovado:** score, tela pública, ranking de magistrado, inferência de "favorabilidade" de decisão.
- **Antes de expor:** revisão humana dos 35 `D`; conferir o caso de forma jurídica divergente; decidir se a segunda
  consulta por token vale o ruído.
- **Implementação (fase 2, fora deste piloto):** migração `tjrj_consulta`/`tjrj_decisao` espelhando as tabelas do
  TCE-RJ, ferramenta sob demanda, fora do score e testes; atualizar `ARCHITECTURE.md`, `REQUIREMENTS.md` e `STEPS.md`
  com o que foi medido.

## 6. Referências

- [Plano do piloto](juscraper-tjrj-piloto.md).
- [juscraper — repositório](https://github.com/jtrecenti/juscraper) e [PyPI 0.6.0](https://pypi.org/project/juscraper/0.6.0/).
- [Notebook do TJRJ](https://jtrecenti.github.io/juscraper/notebooks/tjrj.html) e [ComunicaCNJ](https://jtrecenti.github.io/juscraper/notebooks/comunica_cnj.html).
- [falsos-positivos.md](../falsos-positivos.md) — indício para verificação, nunca culpa.
