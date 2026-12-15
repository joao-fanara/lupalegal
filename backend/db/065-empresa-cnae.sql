-- CNAEs (principal e secundários) de todos os estabelecimentos de cada raiz, da base aberta da Receita (Estabelecimentos*.zip,
-- colunas 11 e 12; tools/receita_vinculos.py lê, tools/doerj_vinculos.py grava, na mesma troca de empresa_receita).
-- Serve ao alerta "contrato fora do ramo principal" (RF-INX-4), CONTEXTO fora do score: o ramo do contrato só em CNAE secundário.
-- Só código de atividade de pessoa jurídica; nenhum dado pessoal. `principal = 1` é o CNAE da matriz (o mesmo de empresa_receita.cnae).
CREATE TABLE IF NOT EXISTS empresa_cnae (
  raiz CHAR(8) NOT NULL,
  cnae CHAR(7) NOT NULL,
  principal TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: CNAE principal da matriz',
  edicao VARCHAR(7) DEFAULT NULL COMMENT 'edição da base da Receita, AAAA-MM',
  PRIMARY KEY (raiz, cnae),
  KEY ix_empresa_cnae_cnae (cnae)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
