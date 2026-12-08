-- Convênios, cooperações, acordos e protocolos do sistema SECTI, derivados do texto do DOERJ.
-- Carregar com tools/doerj_acordos.py. Fonte: extrato do instrumento ou portaria de gestor/coordenador.
CREATE TABLE IF NOT EXISTS acordo_instrumento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  ordem SMALLINT UNSIGNED NOT NULL,
  fonte VARCHAR(10) NOT NULL,
  tipo VARCHAR(10) NOT NULL,
  numero VARCHAR(60) DEFAULT NULL,
  instrumento VARCHAR(300) NOT NULL,
  partes VARCHAR(500) DEFAULT NULL,
  parceiro VARCHAR(300) NOT NULL,
  tipo_parceiro VARCHAR(12) NOT NULL,
  municipio VARCHAR(80) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  objeto VARCHAR(700) DEFAULT NULL,
  assinatura DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  como VARCHAR(60) DEFAULT NULL,
  UNIQUE KEY ux_acordo_ato (ato_id, ordem),
  KEY ix_acordo_municipio (municipio),
  CONSTRAINT fk_acordo_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
