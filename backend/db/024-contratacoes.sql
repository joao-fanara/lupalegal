-- Derivados do texto do DOERJ; não são cadastro de execução contratual.
-- Carregar com tools/doerj_contratacoes.py. Não modifica ato_prazo.
CREATE TABLE IF NOT EXISTS contratacao_instrumento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  ordem SMALLINT UNSIGNED NOT NULL,
  tipo VARCHAR(20) NOT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  instrumento VARCHAR(300) NOT NULL,
  partes VARCHAR(500) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  valor VARCHAR(160) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  como VARCHAR(60) NOT NULL,
  rescisao TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY ux_contratacao_ato (ato_id, ordem),
  KEY ix_contratacao_processo (processo),
  KEY ix_contratacao_fim (fim),
  CONSTRAINT fk_contratacao_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licitacao_publicacao (
  ato_id VARCHAR(191) NOT NULL PRIMARY KEY,
  fase VARCHAR(30) NOT NULL,
  modalidade VARCHAR(30) DEFAULT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  trecho VARCHAR(1000) NOT NULL,
  KEY ix_licitacao_processo (processo),
  KEY ix_licitacao_fase (fase),
  CONSTRAINT fk_licitacao_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
