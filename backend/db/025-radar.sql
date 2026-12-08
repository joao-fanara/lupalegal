-- Radar de projetos de lei de CT&I nas Câmaras Municipais (derivados; não tocam `atos`).
-- Carregar com tools/doerj_radar.py. Fonte: API do SAPL de cada Câmara.
CREATE TABLE IF NOT EXISTS radar_camara (
  codigo_ibge CHAR(7) NOT NULL PRIMARY KEY,
  municipio VARCHAR(80) NOT NULL,
  sistema VARCHAR(20) NOT NULL,
  url VARCHAR(200) DEFAULT NULL,
  total_materias INT UNSIGNED DEFAULT NULL,
  ultima_coleta DATETIME DEFAULT NULL,
  erro VARCHAR(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_projeto (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo_ibge CHAR(7) NOT NULL,
  materia_id INT UNSIGNED NOT NULL,
  tipo VARCHAR(80) NOT NULL,
  numero INT UNSIGNED DEFAULT NULL,
  ano SMALLINT UNSIGNED DEFAULT NULL,
  data_apresentacao DATE NOT NULL,
  ementa TEXT NOT NULL,
  temas VARCHAR(400) NOT NULL,
  termos VARCHAR(400) NOT NULL,
  quadrante VARCHAR(4) DEFAULT NULL,
  estagio VARCHAR(12) NOT NULL,
  status_texto VARCHAR(300) DEFAULT NULL,
  ultimo_local VARCHAR(200) DEFAULT NULL,
  ultima_tramitacao DATE DEFAULT NULL,
  passou_ccj TINYINT(1) NOT NULL DEFAULT 0,
  na_ccj TINYINT(1) NOT NULL DEFAULT 0,
  url_materia VARCHAR(300) NOT NULL,
  url_texto VARCHAR(500) DEFAULT NULL,
  primeira_coleta DATE NOT NULL,
  estagio_anterior VARCHAR(12) DEFAULT NULL,
  mudou_em DATE DEFAULT NULL,
  UNIQUE KEY ux_radar_projeto (codigo_ibge, materia_id),
  KEY ix_radar_estagio (estagio),
  KEY ix_radar_data (data_apresentacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_projeto_autor (
  projeto_id INT UNSIGNED NOT NULL,
  nome VARCHAR(160) NOT NULL,
  tipo_autor VARCHAR(80) NOT NULL DEFAULT '',
  KEY ix_radar_autor_projeto (projeto_id),
  CONSTRAINT fk_radar_autor_projeto FOREIGN KEY (projeto_id) REFERENCES radar_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS radar_secretaria (
  codigo_ibge CHAR(7) NOT NULL PRIMARY KEY,
  orgao VARCHAR(200) NOT NULL,
  tipo_unidade VARCHAR(60) DEFAULT NULL,
  email VARCHAR(190) DEFAULT NULL,
  telefone VARCHAR(120) DEFAULT NULL,
  site VARCHAR(400) DEFAULT NULL,
  tipo_contato VARCHAR(30) DEFAULT NULL,
  titular VARCHAR(160) DEFAULT NULL,
  fonte_url VARCHAR(500) DEFAULT NULL,
  contato_url VARCHAR(500) DEFAULT NULL,
  obtido_em DATE DEFAULT NULL,
  contato_confirmado TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
