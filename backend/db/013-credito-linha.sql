-- As linhas dos anexos de crédito suplementar (Fase 8), lidas pelo
-- `tools/doerj_creditos.py` pela geometria da página.
--
-- Uma linha por (programa de trabalho, natureza, fonte, valor) de um anexo.
-- `verificado` = a soma do anexo bateu ao centavo com o TOTAL impresso E o
-- anexo foi ligado ao decreto que declara esse total. Conta só o verificado:
-- anexo parcialmente publicado como imagem não bate, e número parcial com cara
-- de total é o pior resultado possível.
CREATE TABLE IF NOT EXISTS credito_linha (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  edicao_id   INT UNSIGNED NOT NULL,
  ato_id      VARCHAR(191) DEFAULT NULL COMMENT 'o decreto; nulo se não achou quem declara o total',
  anexo       TINYINT UNSIGNED NOT NULL COMMENT 'ordem do anexo na edição',
  tipo        ENUM('credito','modalidade','outro') NOT NULL,
  verificado  TINYINT(1) NOT NULL DEFAULT 0,
  pagina      SMALLINT UNSIGNED NOT NULL,
  programa    CHAR(22) NOT NULL COMMENT 'UO.função.subfunção.programa.ação',
  uo          CHAR(5) NOT NULL COMMENT 'unidade orçamentária; 40xxx é o sistema da SECTI',
  esfera      CHAR(1) DEFAULT NULL COMMENT 'F fiscal, S seguridade, I investimento',
  natureza    CHAR(4) NOT NULL COMMENT '3190 folha, 3390 custeio, 4490 investimento...',
  fonte       VARCHAR(12) DEFAULT NULL,
  sentido     ENUM('acrescimo','reducao') NOT NULL,
  valor       DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (id),
  KEY k_edicao (edicao_id),
  KEY k_uo (uo, verificado),
  KEY k_ato (ato_id),
  CONSTRAINT fk_credito_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE CASCADE,
  CONSTRAINT fk_credito_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
