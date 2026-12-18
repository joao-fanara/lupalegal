-- CADIM da ALERJ (RF-CAD-1, 18/12/2026): sanções do Cadastro de Inadimplentes, publicadas no portal de transparência da Assembleia.
-- Carregada por tools/doerj_alerj_cadim.py (cron diário). Leitura pura em /painel/sancionados e na ficha da empresa: não entra em
-- score, fator nem padrão. A página traz CPF de pessoa física sob o rótulo "CNPJ"; só pessoa jurídica com DV válido é gravada.
CREATE TABLE IF NOT EXISTS alerj_sancao (
  id_alerj INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'número do registro na página (sanctioned-company-<id>)',
  cnpj CHAR(14) NOT NULL COMMENT 'só pessoa jurídica com DV válido; CPF nunca é gravado',
  nome VARCHAR(300) NOT NULL,
  tipo VARCHAR(200) NOT NULL COMMENT 'rótulo do tipo de sanção, como a ALERJ escreve',
  situacao VARCHAR(20) DEFAULT NULL COMMENT 'Vigente ou Encerrada, como a página mostra no dia da carga',
  processo VARCHAR(60) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  KEY ix_alerj_sancao_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
