-- O nome do órgão (unidade orçamentária) de cada código "UO" dos anexos de crédito, lido do TEXTO dos decretos por `tools/doerj_credito_nomes.py`.
-- O anexo traz só o código da UO ("14010"); o nome vem como cabeçalho no texto. Mesmo critério de `credito_programa`: o nome mais frequente.
CREATE TABLE IF NOT EXISTS credito_uo (
  uo          CHAR(5) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (uo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
