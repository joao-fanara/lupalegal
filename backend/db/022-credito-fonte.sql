-- O nome de cada fonte de recurso dos anexos de crédito, lido da legenda "FONTE 1.500.100 - Ordinários Provenientes de Impostos" que o Diário imprime
-- no fim do anexo, por `tools/doerj_credito_nomes.py`. Mesmo critério de `credito_programa`: o nome mais frequente entre as ocorrências do código.
CREATE TABLE IF NOT EXISTS credito_fonte (
  fonte       VARCHAR(12) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (fonte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
