-- Portal de Compras do Estado (SIGA, compras.rj.gov.br): extrações diárias públicas de contratos e sanções,
-- baixadas pelo cron (tools/doerj_siga.py). Verificado em 25/11/2026: CONTRATOS.zip (CONTRATOS.CSV, 131 mil
-- contratos desde 2011, 98% com CPF/CNPJ) e SANCOES.zip (SANCOES.CSV), latin-1, separador ';', sem login.
--
-- Serve de ponto de checagem do que o Diário publica: o CNPJ do fornecedor pelo mesmo processo e as sanções.
-- Fornecedor pessoa física (CPF) não entra: nem o número nem a linha.
CREATE TABLE IF NOT EXISTS siga_contrato (
  codigo INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'Código do Contrato no SIGA',
  contratacao VARCHAR(20) DEFAULT NULL,
  processo VARCHAR(60) DEFAULT NULL COMMENT 'como o SIGA escreve',
  processo_digitos VARCHAR(40) DEFAULT NULL COMMENT 'só os dígitos, para cruzar com o Diário',
  unidade VARCHAR(120) DEFAULT NULL,
  fornecedor VARCHAR(300) NOT NULL,
  nome_normalizado VARCHAR(300) NOT NULL,
  cnpj CHAR(14) NOT NULL,
  status VARCHAR(30) DEFAULT NULL,
  data_contratacao DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  valor_total DECIMAL(16,2) DEFAULT NULL,
  valor_pago DECIMAL(16,2) DEFAULT NULL,
  data_pub_doerj DATE DEFAULT NULL,
  KEY ix_siga_processo (processo_digitos),
  KEY ix_siga_cnpj (cnpj),
  KEY ix_siga_nome (nome_normalizado(120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS siga_sancao (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cnpj CHAR(14) NOT NULL,
  fornecedor VARCHAR(300) NOT NULL,
  enquadramento VARCHAR(200) DEFAULT NULL COMMENT 'base legal e tipo: multa, advertência, suspensão, impedimento...',
  processo VARCHAR(60) DEFAULT NULL,
  efetivacao DATE DEFAULT NULL,
  inicio DATE DEFAULT NULL,
  fim DATE DEFAULT NULL,
  motivo VARCHAR(300) DEFAULT NULL,
  orgao VARCHAR(200) DEFAULT NULL COMMENT 'órgão ou entidade que aplicou',
  status VARCHAR(30) DEFAULT NULL COMMENT 'Vigente, Decorrido, Multado, Advertido...',
  KEY ix_sancao_cnpj (cnpj)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data de cada extração carregada: a página diz de quando é o dado, e a carga não troca dado bom por arquivo ruim.
CREATE TABLE IF NOT EXISTS siga_extracao (
  arquivo VARCHAR(40) NOT NULL PRIMARY KEY,
  data_extracao DATE NOT NULL,
  linhas INT UNSIGNED NOT NULL,
  carregado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
