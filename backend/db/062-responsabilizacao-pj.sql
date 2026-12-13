-- Processos de responsabilização de pessoa jurídica (Lei 12.846), para o rótulo de fraude (R5) do teste retroativo:
-- docs/indicios/fontes-rotulo-fraude.md. Duas fontes: o CGU-PJ (CGUPJ.csv, só nome da empresa, sem CNPJ) e os atos do Diário
-- (CNPJ no texto). Só empresa: nome de pessoa física nunca entra. Carga: tools/doerj_responsabilizacao.py.
-- casamento: 'cnpj' = CNPJ no texto do ato; 'nome_unico' = o nome da fonte bate com UMA raiz da Receita; 'sem' = sem raiz.
CREATE TABLE IF NOT EXISTS responsabilizacao_pj (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fonte ENUM('cgu_pj','doerj') NOT NULL,
  processo VARCHAR(60) NOT NULL COMMENT 'cgu_pj: Numero Processo; doerj: id do ato',
  raiz CHAR(8) DEFAULT NULL,
  nome_empresa VARCHAR(300) NOT NULL COMMENT 'razão social como na fonte; só empresa',
  assunto VARCHAR(300) NOT NULL DEFAULT '',
  uf CHAR(2) DEFAULT NULL,
  data_instauracao DATE DEFAULT NULL,
  fase VARCHAR(80) DEFAULT NULL,
  data_fase DATE DEFAULT NULL,
  ato_id VARCHAR(191) DEFAULT NULL COMMENT 'doerj: atos.id',
  casamento ENUM('cnpj','nome_unico','sem') NOT NULL,
  KEY ix_resp_pj_raiz (raiz),
  KEY ix_resp_pj_fonte (fonte, processo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
