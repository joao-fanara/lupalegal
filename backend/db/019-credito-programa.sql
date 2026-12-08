-- O nome de cada programa de trabalho / ação dos anexos de crédito, lido do TEXTO dos decretos por `tools/doerj_credito_nomes.py`.
-- O anexo traz só o código (UO.função.subfunção.programa.ação); o nome impresso vem logo depois dele no texto, abreviado como o Diário imprime.
-- `ocorrencias` / `de_total`: quantas vezes o nome escolhido aparece entre todas as ocorrências do código (nome firme = os dois números próximos).
CREATE TABLE IF NOT EXISTS credito_programa (
  programa    CHAR(22) NOT NULL,
  nome        VARCHAR(160) NOT NULL,
  ocorrencias INT UNSIGNED NOT NULL DEFAULT 1,
  de_total    INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (programa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
