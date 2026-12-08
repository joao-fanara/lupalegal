-- O decreto que abre crédito (suplementar, especial ou extraordinário), lido do TEXTO pelo `tools/doerj_credito_decretos.py`.
-- Spec: docs/superpowers/specs/2026-10-22-credito-suplementar-design.md.
--
-- O dinheiro que entra em conta continua sendo o das linhas verificadas de `credito_linha` (anexo). Aqui fica o que o decreto DIZ:
-- o valor declarado, se é para uma entidade ou para "diversos órgãos", o fundamento da compensação como publicado (itens do art. 120 da
-- Lei Estadual nº 287/1979: o decreto não diz o que cada item é, e a ferramenta não inventa), as palavras que o próprio decreto usa
-- na frase da compensação, a lei orçamentária e os processos SEI.
CREATE TABLE IF NOT EXISTS credito_decreto (
  ato_id                 VARCHAR(191) NOT NULL,
  numero                 VARCHAR(12) NOT NULL,
  data_decreto           DATE DEFAULT NULL,
  tipo_credito           ENUM('suplementar','especial','extraordinario') NOT NULL,
  beneficiario           VARCHAR(300) NOT NULL COMMENT 'como no título: "DIVERSOS ÓRGÃOS E ENTIDADES ESTADUAIS" ou a entidade',
  e_global               TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'vale para vários órgãos: o detalhe por unidade está no anexo',
  valor_declarado        DECIMAL(15,2) DEFAULT NULL COMMENT 'o valor do artigo 1º, como o decreto declara',
  valor_modalidades      DECIMAL(15,2) DEFAULT NULL COMMENT 'alteração de modalidade de aplicação, quando o decreto faz; não é crédito',
  altera_decreto         VARCHAR(12) DEFAULT NULL COMMENT 'decreto cujo anexo este altera, quando altera',
  compensacao_itens      VARCHAR(40) DEFAULT NULL COMMENT 'itens citados, como publicados: "1,2,3"',
  compensacao_fundamento VARCHAR(200) DEFAULT NULL,
  compensacao_palavras   VARCHAR(200) DEFAULT NULL COMMENT 'o que o decreto escreve na frase: anulacao, excesso_de_arrecadacao, superavit...',
  lei_orcamentaria       VARCHAR(20) DEFAULT NULL,
  processos              VARCHAR(300) DEFAULT NULL,
  PRIMARY KEY (ato_id),
  KEY k_data (data_decreto),
  CONSTRAINT fk_credito_decreto_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
