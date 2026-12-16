-- Histórico do método de leitura de casos (RF-MET-5, AD-MET-1; app/Leitura.php, tools/leitura_casos.php).
-- Por fornecedor e achado: a primeira e a última vez em que o achado apareceu, a família, o grau e a versão das regras (hash do código de
-- leitura, do catálogo e do score). `reconstruido` = 1 quando a linha veio da reconstrução pela data do fato (`desde`), não de uma execução diária.
CREATE TABLE IF NOT EXISTS achado_historico (
  raiz CHAR(8) NOT NULL,
  achado VARCHAR(40) NOT NULL COMMENT 'fator de Empresas::PESOS ou alerta de contexto (Leitura::FAMILIAS)',
  familia VARCHAR(20) NOT NULL,
  grau VARCHAR(10) NOT NULL COMMENT 'anotacao ou pista',
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  versao CHAR(12) NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (raiz, achado),
  KEY ix_achado_ultima (ultima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- O caso do fornecedor: grau (padrao, pista, anotacao), famílias com pista e a data em que virou padrão (a primeira em que 3 famílias tinham pista em 24 meses).
CREATE TABLE IF NOT EXISTS caso_historico (
  raiz CHAR(8) NOT NULL PRIMARY KEY,
  grau VARCHAR(10) NOT NULL,
  familias VARCHAR(120) NOT NULL DEFAULT '',
  padrao_desde DATE NULL,
  primeira DATE NOT NULL,
  ultima DATE NOT NULL,
  versao CHAR(12) NOT NULL,
  reconstruido TINYINT(1) NOT NULL DEFAULT 0,
  KEY ix_caso_grau (grau, padrao_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
