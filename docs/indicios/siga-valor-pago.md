# Valor pago no SIGA: até onde a fonte vai (22/12/2026)

**Conclusão:** o arquivo de contratos do SIGA **não traz valor pago de nenhum contrato datado depois de 06/09/2023**. O campo vem em branco, não zero. É limite da
fonte, não da nossa carga, e não diz nada sobre o contrato, o órgão ou a empresa.

## O que foi comprovado

Arquivo de 22/12/2026, todas as 132.021 linhas (com e sem CNPJ):

| Contratos datados de | Empenhado | Liquidado | Pago |
|---|---|---|---|
| 2011 a 2015 | em branco | em branco | em branco |
| 2016 a 06/09/2023 | preenchido na maioria | preenchido em boa parte | 37.335 contratos |
| 07/09 a 29/12/2023 | preenchido na maioria | em branco | em branco |
| 2024 a 2026 (30.909) | em branco | em branco | em branco |

- **Parado:** entre 25/11 e 22/12/2026, nenhuma das três colunas mudou em nenhum contrato, e os 825 contratos novos vieram sem elas. No mesmo período, 157 mudaram de valor
  total. O arquivo é atualizado; essas colunas, não.
- **Já foi vivo:** entre a cópia pública de 23/06/2022 e a de hoje, 2.221 contratos aumentaram o valor pago e 1.754 passaram a ter algum.
- **A página do Estado mostra o mesmo.** Quatro contratos consultados no Portal de Compras, na coluna "Valor Total Executado": os de 2022 e 2023 têm valor, igual ao
  "pago" do arquivo; os de 2024 e 2025 estão em branco. A página informa atualização em 22/12/2026.
- **O aviso oficial não cobre esse período.** A página explica só a falta de 2011 a 2015 (o sistema financeiro antigo, trocado pelo Siafe-Rio em 2016) e remete ao Portal da
  Transparência. Não achei aviso sobre 2023 em diante. O Plano de Dados Abertos de 2026 lista a base como diária, sem dizer que essas colunas pararam.

## O que não foi comprovado

- **O dia e o motivo da parada.** A última data de contrato com pagamento indica que a coluna ainda era alimentada em 06/09/2023; não diz quando parou.
- **O significado exato de "pago"** (se acumula anos, se inclui restos a pagar). Não achei dicionário de dados.
- **Outra fonte por contrato.** O dado de origem seria o Siafe-Rio. Falta ver se o Portal da Transparência permite ligar pagamento a contrato.

## Efeito no LupaLegal

O fator `pago_acima` depende dessa coluna. Para contrato datado depois de 06/09/2023 ele **não pode disparar**, e o silêncio não quer dizer que o pagamento foi conferido. São
34.670 dos 129.830 contratos com CNPJ. Nos anteriores, o valor é o de quando a coluna parou, e pode estar defasado.

Nada foi alterado no score. **Proposta, a decidir:** a ficha dizer "valor pago não informado pela fonte" nesses casos, sem mudar pontos.

## Fontes

- Arquivo: https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip
- Consulta e aviso: https://www.compras.rj.gov.br/Contrato/buscar.action
- Cópia de 2022: https://web.archive.org/web/20220624021302/https://www.compras.rj.gov.br/siga/imagens/CONTRATOS.zip
- Plano de Dados Abertos: https://www.rj.gov.br/planejamento/sites/default/files/arquivos_paginas/SEI_128371459_Plano_de_Dados_Abertos___PDA%20-2026.pdf
