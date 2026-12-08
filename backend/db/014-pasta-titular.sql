-- Quem estava à frente de cada pasta, e com que nome a pasta aparecia, lido da
-- capa do Diário pelo `tools/doerj_titulares.py --gravar` (lente 2).
--
-- Uma linha por (edição lida, pasta). Não é período: a capa diz "neste dia,
-- esta pasta tinha este titular", e juntar dias em períodos é trabalho da
-- página, que mostra também os meses em que a pasta não aparece na capa.
CREATE TABLE IF NOT EXISTS pasta_titular (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  data_pub  DATE NOT NULL,
  pasta     VARCHAR(255) NOT NULL COMMENT 'como a capa escreve',
  titular   VARCHAR(255) NOT NULL,
  interino  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY k_data (data_pub),
  KEY k_pasta (pasta(60))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A lente 2 conta atos por vinculada, ano e tipo. Sem este índice a contagem
-- varre 447 mil linhas (3,5 s); com ele, lê só o índice.
ALTER TABLE atos ADD KEY ix_entidade_data (entidade_sistema, data_pub, tipo);
