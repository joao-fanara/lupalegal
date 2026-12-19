-- Contratos da ALERJ (RF-ACT-1, 18/12/2026): contratos em vigor publicados no portal de transparência da Assembleia, com o CNPJ do
-- contratado. Carregada por tools/doerj_alerj_contratos.py (cron diário). Leitura pura em /painel/alerj-contratos e na ficha da empresa:
-- a ALERJ é outro Poder, contratar com ela não é indício e não entra em score, fator nem padrão. Documento que não é CNPJ com DV válido
-- (pode ser pessoa física) não é gravado.
CREATE TABLE IF NOT EXISTS alerj_contrato (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(40) NOT NULL COMMENT 'número original, como a ALERJ publica',
  cnpj CHAR(14) NOT NULL COMMENT 'só com dígito verificador válido',
  contratado VARCHAR(300) NOT NULL,
  valor DECIMAL(16,2) DEFAULT NULL,
  objeto TEXT,
  modalidade VARCHAR(120) DEFAULT NULL,
  situacao VARCHAR(40) DEFAULT NULL,
  tipo VARCHAR(40) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL COMMENT 'início e fim vazios na origem em 18/12/2026; gravados se aparecerem',
  visto_primeiro DATE NOT NULL,
  visto_ultimo DATE NOT NULL COMMENT 'a página só mostra os vigentes; saiu da lista = visto_ultimo antigo',
  UNIQUE KEY uq_alerj_contrato (numero, cnpj),
  KEY ix_alerj_contrato_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
