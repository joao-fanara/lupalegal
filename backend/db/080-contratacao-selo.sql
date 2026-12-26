-- Selo de proveniência dos derivados de contratação (25/12/2026). CANDIDATA: não aplicar em produção (NO-GO até a
-- prova no Percona descartável e a definição dos consumidores; ver docs/contratacoes-selo-proveniencia.md).
-- Aditiva e idempotente: só cria tabela nova; nenhuma tabela existente é alterada. hash_fonte = SHA-256 canônico
-- (com tipos; NULL != '') dos seis campos de atos/ato_corpo lidos por tools/doerj_contratacoes.py; versao = versão
-- do algoritmo. Sem selo = legado DESCONHECIDO (não válido, não defasado). Sem backfill automático.
CREATE TABLE IF NOT EXISTS contratacao_selo (
  ato_id VARCHAR(191) NOT NULL PRIMARY KEY,
  versao TINYINT UNSIGNED NOT NULL,
  hash_fonte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  selado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_contratacao_selo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
