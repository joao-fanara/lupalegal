-- Sanções federais da CGU (Portal da Transparência): CEIS (empresas inidôneas e suspensas) e CNEP (punidas pela Lei
-- Anticorrupção). Baixadas pelo cron (tools/doerj_cgu.py) de dadosabertos-download.cgu.gov.br; verificado em 25/11/2026:
-- CEIS 23.596 sanções (14.570 de empresas, 9.015 de pessoas físicas), CNEP 1.868; latin-1, ';', atualização diária.
--
-- Pessoa jurídica: CNPJ completo (público). Pessoa física: a CGU publica o CPF inteiro, mas aqui fica SÓ o CPF mascarado
-- no formato da Receita ("***123456**"), que basta para cruzar com o sócio. Linhas de pessoa física só a área interna lê.
CREATE TABLE IF NOT EXISTS sancao_federal (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cadastro VARCHAR(4) NOT NULL COMMENT 'CEIS ou CNEP',
  codigo VARCHAR(20) DEFAULT NULL COMMENT 'código da sanção na CGU',
  tipo_pessoa CHAR(1) NOT NULL COMMENT 'J ou F',
  cnpj CHAR(14) DEFAULT NULL,
  cpf_mascarado VARCHAR(14) DEFAULT NULL COMMENT 'só pessoa física, como a Receita mascara',
  nome VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  categoria VARCHAR(200) DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  publicacao DATE DEFAULT NULL,
  orgao VARCHAR(255) DEFAULT NULL COMMENT 'órgão sancionador',
  uf CHAR(2) DEFAULT NULL,
  esfera VARCHAR(30) DEFAULT NULL,
  abrangencia VARCHAR(200) DEFAULT NULL,
  fundamentacao VARCHAR(500) DEFAULT NULL,
  processo VARCHAR(100) DEFAULT NULL,
  valor_multa DECIMAL(16,2) DEFAULT NULL,
  KEY ix_federal_cnpj (cnpj),
  KEY ix_federal_pessoa (nome_normalizado(120), cpf_mascarado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
