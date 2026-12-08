-- Projetos do radar já incluídos em algum e-mail de alerta (tools/doerj_radar.py --alertar).
CREATE TABLE IF NOT EXISTS radar_alerta (
  projeto_id INT UNSIGNED NOT NULL PRIMARY KEY,
  enviado_em DATETIME NOT NULL,
  CONSTRAINT fk_radar_alerta_projeto FOREIGN KEY (projeto_id) REFERENCES radar_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
