# Indicador de dispensa por unidade gestora — modo sombra

**Fora do score das empresas e dos órgãos; sem cron, banco, deploy, publicação ou alerta automático.** A obrigação de examinar o total da unidade é distinta do fator de risco de fornecedor já existente.

## Por que existe

O art. 75, § 1º, da Lei 14.133/2021 exige examinar os valores da unidade gestora no exercício financeiro e as contratações de mesma natureza/ramo. A agregação por fornecedor deixa escapar compras de fornecedores independentes. Limites, hipótese legal, exceções (§ 2º, § 7º), natureza dos objetos, unidade gestora e valores precisam ser verificados. Fontes: [Lei 14.133](https://www.planalto.gov.br/ccivil_03/_ato2019-2022/2021/lei/l14133.htm), [TCU, dispensa por valor](https://licitacoesecontratos.tcu.gov.br/5-10-2-1-dispensa-em-razao-do-valor-incisos-i-e-ii-2/), [Decreto 12.807/2025](https://www.planalto.gov.br/ccivil_03/_ato2023-2026/2025/decreto/d12807.htm).

## Execução local, somente leitura

```sh
python tools/dispensa_ug_sombra.py --sombra --siga-zip /caminho/privado/CONTRATOS.zip --ano 2026 --max-grupos 20
python tools/dispensa_ug_sombra.py --sombra --verificado /caminho/privado/recorte-revisado.json
python -m unittest discover -s tests -p test_dispensa_ug_sombra.py -v
```

- **Triagem SIGA**: lê ZIP oficial (sem extrair o CSV, sem rede), considera registros candidatos do regime/modalidade, ano e status; retém emergência conhecida/indefinida, menção de credenciamento/inexigibilidade/emergência no objeto, status provisório ou desconhecido, falta de assinatura ou link oficial PNCP, campos inválidos, códigos UG/processos/licitações conflitantes e versões conflitantes. Menção textual é veto conservador para revisão de enquadramento, não definição jurídica. Agrupa por **par IDUG/CodUG informado no SIGA e descrição de objeto textual idêntica**, não por fornecedor, com valores inteiros em centavos, deduplicação por código SIGA. Exige dois processos distintos, usa maior valor por processo como aproximação conservadora para não somar lotes ou duplicidades e considera, separadamente para cada referência ordinária, somente processos com valor abaixo do limite. Um contrato isolado acima do limite não é pista de acumulação. Retorna apenas pistas documentais e códigos, sem CPF, CNPJ, fornecedor ou descrição livre. O valor SIGA é **contratado ou estimado**, não comprova despesa anual. Os dois limites ordinários de 2026 são cenários de referência, não inferência de inciso. Não usar a ausência de pistas como ausência de risco. O ZIP e o JSON de saída devem ficar privados. A captura não demonstra cobertura. O piloto recusa outro ano até validação da norma aplicável.
- **Verificado**: o JSON de entrada deve ter recorte com ug_id, ano, inicio 1º/jan, fim do período, cobertura e classificação confirmadas, quantidade_documentos_esperada (contagem documental independente, incluindo exceções), base_valor (contratado_documentado ou despesa_documentada_no_exercicio), limites_centavos por inciso, fonte_limite e fonte_cobertura oficiais. Cada linha: id documental estável, ug_id, data, ramo_id confirmado, inciso I/II, valor_centavos, mesma base_valor, fundamento_confirmado, valor_confirmado, excluida (booleano; exceção exige fonte_excecao), fonte. Confirmações são responsabilidade do revisor, não inferidas pelo software. IDs repetidos idênticos somam uma vez; versões conflitantes invalidam a avaliação. Excesso ou igualdade ao limite é REVISAR, não prova de ilícito. Dados insuficientes geram EVIDENCIA_INSUFICIENTE; abaixo do limite em recorte confirmado, SEM_INDICIO_NO_RECORTE.

## Antes de integrar à rotina

Comparar com fonte oficial (SIGA/PNCP/atos), resolver código da UG e classificação CATMAT/CATSER ou equivalente, confirmar hipótese de dispensa, identificação de consórcio/agência, exceções e base de valor. Medir qualidade de deduplicação, testar dados históricos reais com revisão cega e não misturar valores contratados/estimados/pagos. A saída de triagem não substitui documentação primária e não é um dossiê ou alerta de produção. Este módulo não chama as rotas, banco ou score.
