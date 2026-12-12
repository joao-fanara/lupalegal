-- Preço de medicamento (comprimido e cápsula) comparado com duas referências, como CONTEXTO nas fichas do contrato e da empresa.
-- FORA DO SCORE: nenhum peso, fator ou cache de score lê esta tabela. Medição que motivou: docs/fluxos/18-medicoes.md,
-- "Piloto de preço: medicamento contra o Banco de Preços em Saúde". Coletor: tools/doerj_preco_medicamento.py (troca atômica por
-- preco_medicamento_novo; sem nenhuma base do BPS a tabela não é trocada).
--
-- Fontes: itens de medicamento do SIGA (ITENS_CONTRATOS.CSV, subelemento 33903007, de dentro do CONTRATOS.zip) e as bases anuais
-- compiladas do Banco de Preços em Saúde (Ministério da Saúde; compras públicas registradas por estados e municípios).
-- Regra: forma exatamente COMPRIMIDO ou CAPSULA (sem qualificador); casamento por princípio ativo normalizado (sem acento, sem sal/base,
-- palavras em qualquer ordem), dose (G vira MG) e forma, no mesmo ano. Referência nacional: mediana do BPS com 5 ou mais compras
-- (menos que isso, só bps_n é guardado). Referência do Estado: o menor preço unitário das OUTRAS contratações do SIGA com a mesma
-- chave e ano. A linha só existe se bps_n >= 5 ou estado_n >= 1. O SIGA não informa a marca: genérico e marca, importação por falta do
-- produto e compra pequena explicam parte das diferenças.
CREATE TABLE IF NOT EXISTS preco_medicamento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  contratacao VARCHAR(20) NOT NULL COMMENT 'casa com siga_contrato.contratacao',
  codigo_siga INT UNSIGNED DEFAULT NULL COMMENT 'siga_contrato.codigo (Código do Contrato do CONTRATOS.CSV)',
  raiz CHAR(8) DEFAULT NULL COMMENT '8 primeiros dígitos do CNPJ do fornecedor; só se o documento tem 14 dígitos',
  unidade VARCHAR(120) NOT NULL DEFAULT '' COMMENT 'órgão comprador (coluna Unidade)',
  ano SMALLINT UNSIGNED NOT NULL COMMENT 'ano da Data Contratação',
  id_item INT UNSIGNED NOT NULL,
  medicamento VARCHAR(200) NOT NULL COMMENT 'legível: princípio ativo como no SIGA, dose e forma',
  chave VARCHAR(200) NOT NULL COMMENT 'chave normalizada de casamento: nome | dose | forma',
  qtde DECIMAL(18,4) DEFAULT NULL,
  vl_unit DECIMAL(18,6) NOT NULL,
  bps_n INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'compras do BPS na chave e no ano (sem repetidas)',
  bps_mediana DECIMAL(18,6) DEFAULT NULL COMMENT 'só com bps_n >= 5',
  bps_p25 DECIMAL(18,6) DEFAULT NULL,
  bps_p75 DECIMAL(18,6) DEFAULT NULL,
  estado_n INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'outras contratações do SIGA na chave e no ano',
  estado_min DECIMAL(18,6) DEFAULT NULL COMMENT 'menor vl_unit > 0 entre elas',
  estado_min_unidade VARCHAR(120) DEFAULT NULL,
  estado_min_contratacao VARCHAR(20) DEFAULT NULL,
  carregado_em DATETIME NOT NULL,
  KEY ix_preco_med_codigo (codigo_siga),
  KEY ix_preco_med_raiz (raiz),
  KEY ix_preco_med_contratacao (contratacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
