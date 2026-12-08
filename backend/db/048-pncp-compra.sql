-- Compras publicadas pelo Estado do RJ (CNPJ 42498600000171) no PNCP, Lei 14.133: pregão eletrônico e concorrência eletrônica.
-- Coletor: tools/doerj_pncp.py. Alimenta o fator prazo_curto do score por contrato (indicador R003 do guia de red flags da
-- Open Contracting Partnership): prazo de propostas abaixo do mínimo legal. Dado público de órgão, sem dado pessoal.
CREATE TABLE IF NOT EXISTS pncp_compra (
  numero_controle VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'numeroControlePNCP',
  ano SMALLINT DEFAULT NULL,
  sequencial INT DEFAULT NULL,
  modalidade TINYINT DEFAULT NULL COMMENT '6 pregão eletrônico, 4 concorrência eletrônica',
  modalidade_nome VARCHAR(80) DEFAULT NULL,
  processo VARCHAR(120) DEFAULT NULL,
  processo_digitos VARCHAR(60) DEFAULT NULL COMMENT 'só os dígitos (até 40, como siga_contrato), para cruzar com o Diário',
  objeto VARCHAR(500) DEFAULT NULL,
  unidade VARCHAR(200) DEFAULT NULL,
  publicacao DATETIME DEFAULT NULL,
  abertura DATETIME DEFAULT NULL,
  encerramento DATETIME DEFAULT NULL,
  valor_estimado DECIMAL(16,2) DEFAULT NULL,
  valor_homologado DECIMAL(16,2) DEFAULT NULL,
  situacao VARCHAR(60) DEFAULT NULL,
  srp TINYINT DEFAULT NULL,
  coletado DATETIME NOT NULL,
  KEY ix_pncp_processo (processo_digitos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
