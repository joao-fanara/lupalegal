-- Empresa nomeada em cada instrumento (/contratos) e em cada publicação de licitação (/licitacoes).
-- Carregar com tools/doerj_contratacoes.py (a mesma carga das duas tabelas da 024).
--
-- Derivado do texto do DOERJ: o nome é o que o extrato escreve e o CNPJ só vale com
-- dígitos verificadores corretos. `origem_cnpj` diz de onde veio o número:
--   texto   = escrito no extrato ou na publicação
--   razao   = achado pela razão social na base da Receita (fase 4; correspondência única)
--   manual  = conferido por uma pessoa
-- Sem CNPJ, a chave da empresa é o nome normalizado.
CREATE TABLE IF NOT EXISTS contratacao_empresa (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ato_id VARCHAR(191) NOT NULL,
  fonte VARCHAR(12) NOT NULL COMMENT 'instrumento ou licitacao',
  ordem SMALLINT UNSIGNED NOT NULL COMMENT 'ordem do instrumento na matéria, ou da empresa na publicação',
  papel VARCHAR(20) NOT NULL COMMENT 'contratada, adjudicataria, favorecida',
  nome VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  cnpj CHAR(14) DEFAULT NULL,
  origem_cnpj VARCHAR(10) DEFAULT NULL,
  UNIQUE KEY ux_empresa_ato (ato_id, fonte, ordem),
  KEY ix_empresa_cnpj (cnpj),
  KEY ix_empresa_nome (nome_normalizado(120)),
  CONSTRAINT fk_empresa_ato FOREIGN KEY (ato_id) REFERENCES atos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
