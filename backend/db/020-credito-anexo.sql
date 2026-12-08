-- O total que cada anexo de crédito IMPRIME ("TOTAL 313.376.410,12 313.376.410,12"), lido de `tools/doerj_creditos.py`.
-- Sem ele a página do decreto não consegue mostrar a conta inteira: valor declarado × total impresso × soma das linhas lidas.
-- `verificado` é o resultado do leitor: a soma das linhas bateu com os dois totais impressos, ao centavo.
CREATE TABLE IF NOT EXISTS credito_anexo (
  edicao_id       INT UNSIGNED NOT NULL,
  anexo           TINYINT UNSIGNED NOT NULL COMMENT 'ordem do anexo na edição (a mesma de credito_linha.anexo)',
  ato_id          VARCHAR(191) DEFAULT NULL COMMENT 'o decreto; nulo se não achou quem declara o total',
  tipo            ENUM('credito','modalidade','outro') NOT NULL,
  pagina_total    SMALLINT UNSIGNED NOT NULL,
  total_acrescimo DECIMAL(15,2) NOT NULL,
  total_reducao   DECIMAL(15,2) DEFAULT NULL,
  verificado      TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (edicao_id, anexo),
  KEY k_ato (ato_id),
  CONSTRAINT fk_credito_anexo_edicao FOREIGN KEY (edicao_id) REFERENCES edicoes (id) ON DELETE CASCADE,
  CONSTRAINT fk_credito_anexo_ato FOREIGN KEY (ato_id) REFERENCES atos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
