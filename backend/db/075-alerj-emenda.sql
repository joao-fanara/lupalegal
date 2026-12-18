-- Emendas impositivas da ALERJ (RF-EMD-1, 17/12/2026): portal de transparência novo da ALERJ, JSON aberto, com o CNPJ do beneficiário.
-- Carregada por tools/doerj_alerj_emendas.py (cron diário). Leitura pura na ficha da empresa e em /painel/emendas: não entra em
-- score, fator nem padrão. A execução (dotação, empenhado, liquidado, pago) é da emenda, não do pagamento ao beneficiário.
-- `justificativa` e `observacoes` da fonte não entram: não servem ao cruzamento.
CREATE TABLE IF NOT EXISTS alerj_emenda (
  identificador VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'cod_emenda da ALERJ; casa com a execução',
  ano SMALLINT UNSIGNED NOT NULL,
  numero INT UNSIGNED DEFAULT NULL,
  autor VARCHAR(200) NOT NULL COMMENT 'deputado autor (agente público)',
  valor DECIMAL(16,2) NOT NULL,
  orgao VARCHAR(255) DEFAULT NULL,
  uo VARCHAR(255) DEFAULT NULL,
  acao VARCHAR(255) DEFAULT NULL,
  objeto TEXT,
  beneficiario VARCHAR(400) DEFAULT NULL,
  municipio VARCHAR(120) DEFAULT NULL,
  cnpj CHAR(14) DEFAULT NULL COMMENT 'só com dígito verificador válido',
  modalidade VARCHAR(60) DEFAULT NULL,
  categoria VARCHAR(30) DEFAULT NULL COMMENT 'Revisada, A Revisar ou Impedida (impedimento técnico, não acusação)',
  dotacao DECIMAL(16,2) DEFAULT NULL COMMENT 'dotacao_atualizada somada da execução; NULL = execução não encontrada',
  empenhado DECIMAL(16,2) DEFAULT NULL,
  liquidado DECIMAL(16,2) DEFAULT NULL,
  pago DECIMAL(16,2) DEFAULT NULL,
  KEY ix_emenda_raiz (cnpj),
  KEY ix_emenda_ano (ano)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
