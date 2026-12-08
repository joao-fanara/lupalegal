-- Itens das contratações do SIGA (ITENS_CONTRATOS.CSV, 84 MB, ~346 mil linhas, latin-1, ';', atualizado todo dia, não é zip)
-- e o preço dos itens de MATERIAL muito acima da mediana do Estado (tools/doerj_siga.py). Contexto da ficha, FORA DO SCORE.
-- (contratacao, id_item) repete em ~2 mil linhas do arquivo: por isso id próprio.
CREATE TABLE IF NOT EXISTS siga_item (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  contratacao VARCHAR(20) NOT NULL COMMENT 'casa com siga_contrato.contratacao',
  id_item INT UNSIGNED NOT NULL COMMENT 'código do item no catálogo do SIGA',
  descricao VARCHAR(500) NOT NULL,
  qtde DECIMAL(18,4) DEFAULT NULL,
  vl_unit DECIMAL(18,4) DEFAULT NULL COMMENT 'valor unitário original',
  qtde_aditivada DECIMAL(18,4) DEFAULT NULL,
  vl_unit_aditivado DECIMAL(18,4) DEFAULT NULL,
  elemento VARCHAR(10) DEFAULT NULL COMMENT '339030 e 449052 = material',
  subelemento VARCHAR(10) DEFAULT NULL,
  KEY ix_item_contratacao (contratacao),
  KEY ix_item_codigo (id_item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS siga_item_preco (
  item_id INT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'siga_item.id',
  contratacao VARCHAR(20) NOT NULL,
  id_item INT UNSIGNED NOT NULL,
  ano SMALLINT UNSIGNED NOT NULL COMMENT 'ano da data de contratação',
  vl_unit DECIMAL(18,4) NOT NULL,
  mediana DECIMAL(18,4) NOT NULL COMMENT 'mediana do Estado no mesmo item e ano',
  n_compras INT UNSIGNED NOT NULL,
  razao DECIMAL(12,2) NOT NULL COMMENT 'vl_unit / mediana',
  excesso DECIMAL(18,2) NOT NULL COMMENT '(vl_unit - mediana) * qtde',
  suspeita_unidade TINYINT NOT NULL DEFAULT 0 COMMENT 'razão perto de potência de 10: provável caixa x unidade',
  KEY ix_preco_contratacao (contratacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
